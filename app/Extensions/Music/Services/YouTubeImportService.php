<?php

/**
 * YouTube import service for the Music extension.
 *
 * Pulls videos and playlists from the YouTube Data API v3 and delegates all
 * catalogue persistence to CatalogIngestionService, so the existing business
 * rules (artist/album/genre de-duplication and the rights gate) are never
 * bypassed. Imported videos are always stored with `rights_status = 'unknown'`
 * and `visibility = 'private'`; an administrator must review and license them
 * before they can ever become public.
 *
 * The API key is read from services.youtube.key (YOUTUBE_API_KEY in .env).
 */

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use App\Extensions\Music\Models\Track;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class YouTubeImportService
{
    private const VIDEOS_ENDPOINT = 'https://www.googleapis.com/youtube/v3/videos';

    private const PLAYLIST_ITEMS_ENDPOINT = 'https://www.googleapis.com/youtube/v3/playlistItems';

    /**
     * Import a single YouTube video as a music track.
     *
     * @param array<string, mixed> $extra Extra track attributes (album_id, genre
     *        names, rights_status, visibility, ...). Rights default to `unknown`
     *        and visibility to `private`.
     */
    public function importVideo(string $videoId, array $extra = []): ?Track
    {
        $videos = $this->fetchVideos([$videoId]);

        if ($videos === []) {
            return null;
        }

        return $this->ingestFromVideo($videos[$videoId], $extra);
    }

    /**
     * Import every video of a YouTube playlist, optionally linking all imported
     * tracks to one album id supplied through $extra['album_id'].
     *
     * @param array<string, mixed> $extra Extra track attributes applied to every
     *        imported track.
     * @return array<int, Track>
     */
    public function importPlaylist(string $playlistId, array $extra = []): array
    {
        $videoIds = $this->fetchPlaylistVideoIds($playlistId);

        if ($videoIds === []) {
            return [];
        }

        $videos = $this->fetchVideos($videoIds);
        $tracks = [];

        foreach ($videoIds as $videoId) {
            if (! isset($videos[$videoId])) {
                continue;
            }

            $tracks[] = $this->ingestFromVideo($videos[$videoId], $extra);
        }

        return $tracks;
    }

    /**
     * Ingest a single "videos.list" item through the catalogue service.
     *
     * @param array<string, mixed> $video A raw item from videos.list.
     * @param array<string, mixed> $extra Extra track attributes.
     */
    private function ingestFromVideo(array $video, array $extra): Track
    {
        $snippet = $video['snippet'] ?? [];
        $contentDetails = $video['contentDetails'] ?? [];

        $title = (string) ($snippet['title'] ?? 'Untitled');
        $channelTitle = (string) ($snippet['channelTitle'] ?? 'Unknown Artist');
        $durationMs = isset($contentDetails['duration'])
            ? $this->parseIsoDuration((string) $contentDetails['duration'])
            : null;

        $artist = $this->catalog()->ingestArtist($channelTitle);

        $attributes = array_merge([
            // Imported media is unvetted by default: unknown rights, private.
            'rights_status' => 'unknown',
            'visibility' => 'private',
        ], $extra);

        if ($durationMs !== null) {
            $attributes['duration_ms'] = $attributes['duration_ms'] ?? $durationMs;
        }

        return $this->catalog()->ingestYoutube(
            $artist,
            $title,
            (string) $video['id'],
            $attributes,
        );
    }

    /**
     * Fetch full video resources for the given ids, batched 50 at a time as
     * required by the YouTube API. Returns a map keyed by video id.
     *
     * @param array<int, string> $videoIds
     * @return array<string, array<string, mixed>>
     */
    public function fetchVideos(array $videoIds): array
    {
        $videoIds = array_values(array_unique(array_filter($videoIds)));

        if ($videoIds === []) {
            return [];
        }

        $videos = [];

        foreach (array_chunk($videoIds, 50) as $chunk) {
            $response = $this->client()->get(self::VIDEOS_ENDPOINT, [
                'part' => 'snippet,contentDetails',
                'id' => implode(',', $chunk),
                'key' => $this->apiKey(),
            ]);

            if ($response->failed()) {
                throw new RuntimeException(sprintf(
                    'YouTube videos.list request failed with status %d.',
                    $response->status(),
                ));
            }

            foreach ($response->json('items', []) as $item) {
                $videos[(string) $item['id']] = $item;
            }
        }

        return $videos;
    }

    /**
     * Fetch formatted video items for a YouTube playlist.
     * Includes each video's duration in milliseconds so consumers can compute
     * playlist totals without an extra request.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchPlaylistVideos(string $playlistId): array
    {
        $videoIds = $this->fetchPlaylistVideoIds($playlistId);

        if ($videoIds === []) {
            return [];
        }

        $videos = $this->fetchVideos($videoIds);
        $items = [];

        foreach ($videoIds as $videoId) {
            if (isset($videos[$videoId])) {
                $video = $videos[$videoId];
                $snippet = $video['snippet'] ?? [];
                $contentDetails = $video['contentDetails'] ?? [];
                $durationMs = isset($contentDetails['duration'])
                    ? $this->parseIsoDuration((string) $contentDetails['duration'])
                    : null;
                $items[] = [
                    'id' => $videoId,
                    'title' => $snippet['title'] ?? 'Untitled',
                    'artist' => ['name' => $snippet['channelTitle'] ?? 'Unknown Artist'],
                    'artwork_url' => $snippet['thumbnails']['medium']['url'] ?? $snippet['thumbnails']['default']['url'] ?? null,
                    'source_type' => 'youtube',
                    'youtube_video_id' => $videoId,
                    'duration_ms' => $durationMs,
                ];
            }
        }

        return $items;
    }

    /**
     * Search YouTube Music-style playlists using the Data API v3 search
     * endpoint restricted to type=playlist. Returns dynamic categories keyed
     * by playlist id so they never need to be hardcoded in the frontend.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchPlaylists(string $query = 'musique playlist', int $maxResults = 20): array
    {
        $response = $this->client()->get('https://www.googleapis.com/youtube/v3/search', [
            'part' => 'snippet',
            'q' => $query,
            'type' => 'playlist',
            'maxResults' => $maxResults,
            'key' => $this->apiKey(),
        ]);

        if ($response->failed()) {
            throw new RuntimeException('YouTube playlists search request failed: ' . $response->body());
        }

        $items = [];
        foreach ($response->json('items', []) as $item) {
            $playlistId = $item['id']['playlistId'] ?? null;
            $snippet = $item['snippet'] ?? [];
            if ($playlistId) {
                $items[] = [
                    'id' => $playlistId,
                    'title' => $snippet['title'] ?? 'Playlist',
                    'subtitle' => $snippet['channelTitle'] ?? 'YouTube Music',
                    'description' => $snippet['description'] ?? '',
                    'image' => $snippet['thumbnails']['medium']['url'] ?? $snippet['thumbnails']['default']['url'] ?? null,
                    'playlistId' => $playlistId,
                ];
            }
        }

        return $items;
    }

    /**
     * Fetch every video id of a playlist, following pagination tokens.
     *
     * @return array<int, string>
     */
    public function fetchPlaylistVideoIds(string $playlistId): array
    {
        $videoIds = [];
        $pageToken = null;

        do {
            $query = [
                'part' => 'snippet',
                'playlistId' => $playlistId,
                'maxResults' => 50,
                'key' => $this->apiKey(),
            ];

            if ($pageToken !== null) {
                $query['pageToken'] = $pageToken;
            }

            $response = $this->client()->get(self::PLAYLIST_ITEMS_ENDPOINT, $query);

            if ($response->failed()) {
                throw new RuntimeException(sprintf(
                    'YouTube playlistItems.list request failed with status %d.',
                    $response->status(),
                ));
            }

            foreach ($response->json('items', []) as $item) {
                $videoId = $item['snippet']['resourceId']['videoId'] ?? null;
                if (is_string($videoId) && $videoId !== '') {
                    $videoIds[] = $videoId;
                }
            }

            $pageToken = $response->json('nextPageToken');
        } while (is_string($pageToken) && $pageToken !== '');

        return array_values(array_unique($videoIds));
    }

    /**
     * Convert an ISO 8601 duration (e.g. PT4M13S) to milliseconds.
     */
    private function parseIsoDuration(string $iso8601): ?int
    {
        if (! preg_match('/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $iso8601, $matches)) {
            return null;
        }

        $hours = (int) ($matches[1] ?? 0);
        $minutes = (int) ($matches[2] ?? 0);
        $seconds = (int) ($matches[3] ?? 0);
        $total = $hours * 3600 + $minutes * 60 + $seconds;

        return $total > 0 ? $total * 1000 : null;
    }

    /**
     * Search YouTube videos using the YouTube Data API v3 search endpoint.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchVideos(string $query = 'music hits', int $maxResults = 20): array
    {
        $response = $this->client()->get('https://www.googleapis.com/youtube/v3/search', [
            'part' => 'snippet',
            'q' => $query,
            'type' => 'video',
            'videoCategoryId' => '10',
            'maxResults' => $maxResults,
            'key' => $this->apiKey(),
        ]);

        if ($response->failed()) {
            $response = $this->client()->get('https://www.googleapis.com/youtube/v3/search', [
                'part' => 'snippet',
                'q' => $query,
                'type' => 'video',
                'maxResults' => $maxResults,
                'key' => $this->apiKey(),
            ]);

            if ($response->failed()) {
                throw new RuntimeException('YouTube search request failed: ' . $response->body());
            }
        }

        $items = [];
        foreach ($response->json('items', []) as $item) {
            $videoId = $item['id']['videoId'] ?? null;
            $snippet = $item['snippet'] ?? [];
            if ($videoId) {
                $items[] = [
                    'id' => $videoId,
                    'title' => $snippet['title'] ?? 'Untitled',
                    'artist' => ['name' => $snippet['channelTitle'] ?? 'Unknown Artist'],
                    'artwork_url' => $snippet['thumbnails']['medium']['url'] ?? $snippet['thumbnails']['default']['url'] ?? null,
                    'source_type' => 'youtube',
                    'youtube_video_id' => $videoId,
                ];
            }
        }

        return $items;
    }

    /**
     * Video ids matching a query, in relevance order (embeddable videos only, as the
     * site plays them in the YouTube player). Details come from videos.list.
     *
     * @return list<string>
     *
     * @throws RuntimeException when the YouTube search request fails
     */
    public function searchVideoIds(string $query, int $maxResults = 25): array
    {
        $response = $this->client()->get('https://www.googleapis.com/youtube/v3/search', [
            'part' => 'snippet',
            'q' => $query,
            'type' => 'video',
            'videoEmbeddable' => 'true',
            'regionCode' => (string) config('services.youtube.region', 'FR'),
            'maxResults' => $maxResults,
            'key' => $this->apiKey(),
        ]);

        if ($response->failed()) {
            throw new RuntimeException('YouTube search request failed: ' . $response->status());
        }

        return collect($response->json('items', []))
            ->map(static fn (array $item): ?string => $item['id']['videoId'] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Build the HTTP client used for YouTube API calls (short timeout, JSON).
     */
    private function client(): PendingRequest
    {
        return Http::acceptJson()->timeout(15);
    }

    /**
     * Resolve the configured YouTube API key, failing fast when it is absent
     * so misconfiguration never silently produces empty imports.
     */
    private function apiKey(): string
    {
        $key = (string) config('services.youtube.key', '');

        if ($key === '') {
            throw new RuntimeException('The YouTube API key is not configured (services.youtube.key).');
        }

        return $key;
    }

    /**
     * Resolve the catalogue ingestion service from the container so callers can
     * instantiate this service without wiring dependencies manually.
     */
    private function catalog(): CatalogIngestionService
    {
        return app(CatalogIngestionService::class);
    }
}
