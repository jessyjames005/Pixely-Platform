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
 * Calls go through the Integration Hub connection carrying the "youtube" consumer
 * key, which holds the API key.
 */

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use App\Extensions\Music\Models\Track;
use Illuminate\Support\Str;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionResolverInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;
use RuntimeException;

final class YouTubeImportService
{
    /** Consumer key of the connection; its base URL ends with "/youtube/v3". */
    private const CONNECTION_KEY = 'youtube';

    private const TIMEOUT_SECONDS = 15;

    public function __construct(
        private readonly IntegrationHubClientInterface $hub,
        private readonly ConnectionResolverInterface $connections,
    ) {
    }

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
            $response = $this->send('videos', [
                'part' => 'snippet,contentDetails',
                'id' => implode(',', $chunk),
            ]);

            if ($response['failed']) {
                throw new RuntimeException(sprintf(
                    'YouTube videos.list request failed with status %d.',
                    $response['status'],
                ));
            }

            foreach ($response['body']['items'] ?? [] as $item) {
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
        $response = $this->send('search', [
            'part' => 'snippet',
            'q' => $query,
            'type' => 'playlist',
            'maxResults' => $maxResults,
        ]);

        if ($response['failed']) {
            throw new RuntimeException('YouTube playlists search request failed: ' . $response['status']);
        }

        $items = [];
        foreach ($response['body']['items'] ?? [] as $item) {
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
            ];

            if ($pageToken !== null) {
                $query['pageToken'] = $pageToken;
            }

            $response = $this->send('playlistItems', $query);

            if ($response['failed']) {
                throw new RuntimeException(sprintf(
                    'YouTube playlistItems.list request failed with status %d.',
                    $response['status'],
                ));
            }

            foreach ($response['body']['items'] ?? [] as $item) {
                $videoId = $item['snippet']['resourceId']['videoId'] ?? null;
                if (is_string($videoId) && $videoId !== '') {
                    $videoIds[] = $videoId;
                }
            }

            $pageToken = $response['body']['nextPageToken'] ?? null;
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
        $search = [
            'part' => 'snippet',
            'q' => $query,
            'type' => 'video',
            'maxResults' => $maxResults,
        ];
        $response = $this->send('search', $search + ['videoCategoryId' => '10']);

        if ($response['failed']) {
            $response = $this->send('search', $search);

            if ($response['failed']) {
                throw new RuntimeException('YouTube search request failed: ' . $response['status']);
            }
        }

        $items = [];
        foreach ($response['body']['items'] ?? [] as $item) {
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
        $response = $this->send('search', [
            'part' => 'snippet',
            'q' => $query,
            'type' => 'video',
            'videoEmbeddable' => 'true',
            'regionCode' => (string) config('services.youtube.region', 'FR'),
            'maxResults' => $maxResults,
        ]);

        if ($response['failed']) {
            throw new RuntimeException('YouTube search request failed: ' . $response['status']);
        }

        return collect($response['body']['items'] ?? [])
            ->map(static fn (array $item): ?string => $item['id']['videoId'] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * GET a Data API resource through the Integration Hub. A missing connection
     * fails fast so that misconfiguration never silently yields empty imports.
     * The provider's error body is deliberately not propagated.
     *
     * @param array<string, int|string> $query
     * @return array{failed: bool, status: int, body: array<string, mixed>}
     */
    private function send(string $resource, array $query): array
    {
        $connection = $this->connections->resolve(self::CONNECTION_KEY);

        if ($connection === null) {
            throw new RuntimeException('The YouTube connection is not configured.');
        }

        $result = $this->hub->dispatch(new IntegrationRequest(
            correlationId: (string) Str::uuid(),
            connection: $connection,
            action: new IntegrationAction(actionName: $resource, parameters: [
                'query' => $query,
                'headers' => ['Accept' => 'application/json'],
                'timeout' => self::TIMEOUT_SECONDS,
            ]),
        ));

        $metadata = $result->isAccepted()
            ? ($result->getExecutionReference()->metadata ?? [])
            : $result->getMetadata();
        $body = $metadata['body'] ?? null;

        return [
            'failed' => ! $result->isAccepted(),
            // Zero when no HTTP response was received.
            'status' => (int) ($metadata['status'] ?? 0),
            'body' => is_array($body) ? $body : [],
        ];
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
