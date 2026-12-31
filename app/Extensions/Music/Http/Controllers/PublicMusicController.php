<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers;

use App\Extensions\Music\Models\Album;
use App\Extensions\Music\Models\Artist;
use App\Extensions\Music\Models\Genre;
use App\Extensions\Music\Models\Track;
use App\Extensions\Music\Services\TrackMetaService;
use App\Extensions\Music\Services\YouTubeImportService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Public read-only controller for the Music extension.
 *
 * Exposes rights-cleared public tracks, albums, artists, and genres
 * under /api/v1/public/music/... with rate limiting and strict validation.
 */
final class PublicMusicController extends Controller
{
    /**
     * List public published tracks with optional filtering and search.
     */
    public function tracks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'search' => ['sometimes', 'string', 'max:200'],
            'artist_id' => ['sometimes', 'integer', 'exists:music_artists,id'],
            'album_id' => ['sometimes', 'integer', 'exists:music_albums,id'],
            'genre_id' => ['sometimes', 'integer', 'exists:music_genres,id'],
        ]);

        $query = Track::query()
            ->with(['artist', 'album', 'genres'])
            ->where('visibility', 'public')
            ->where('rights_status', '!=', 'unknown')
            ->where('status', 'ready');

        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where('title', 'like', '%' . $search . '%');
        }

        if (!empty($validated['artist_id'])) {
            $query->where('artist_id', $validated['artist_id']);
        }

        if (!empty($validated['album_id'])) {
            $query->where('album_id', $validated['album_id']);
        }

        if (!empty($validated['genre_id'])) {
            $query->whereHas('genres', fn ($q) => $q->where('music_genres.id', $validated['genre_id']));
        }

        $perPage = 20;
        $tracks = $query->orderBy('title')->paginate($perPage);

        return response()->json($tracks);
    }

    /**
     * Show a public track detail.
     */
    public function trackDetails(int $id): JsonResponse
    {
        $track = Track::query()
            ->with(['artist', 'album', 'genres'])
            ->where('visibility', 'public')
            ->where('rights_status', '!=', 'unknown')
            ->where('status', 'ready')
            ->find($id);

        if (!$track) {
            return response()->json(['error' => 'Track not found or not available.'], 404);
        }

        return response()->json(['data' => $track]);
    }

    /**
     * List public albums.
     */
    public function albums(Request $request): JsonResponse
    {
        $albums = Album::query()
            ->with([
                'artist',
                'tracks' => fn ($q) => $q
                    ->where('visibility', 'public')
                    ->where('rights_status', '!=', 'unknown'),
            ])
            ->orderBy('title')
            ->paginate(20);

        return response()->json($albums);
    }

    /**
     * Show album detail with tracks.
     */
    public function albumDetails(int $id): JsonResponse
    {
        $album = Album::query()
            ->with([
                'artist',
                'tracks' => fn ($q) => $q
                    ->where('visibility', 'public')
                    ->where('rights_status', '!=', 'unknown'),
            ])
            ->find($id);

        if (!$album) {
            return response()->json(['error' => 'Album not found.'], 404);
        }

        return response()->json(['data' => $album]);
    }

    /**
     * List public artists.
     */
    public function artists(Request $request): JsonResponse
    {
        $artists = Artist::query()
            ->withCount([
                'tracks' => fn ($q) => $q
                    ->where('visibility', 'public')
                    ->where('rights_status', '!=', 'unknown'),
            ])
            ->orderBy('name')
            ->paginate(20);

        return response()->json($artists);
    }

    /**
     * Show artist detail with albums and tracks.
     */
    public function artistDetails(int $id): JsonResponse
    {
        $artist = Artist::query()
            ->with([
                'albums',
                'tracks' => fn ($q) => $q
                    ->where('visibility', 'public')
                    ->where('rights_status', '!=', 'unknown'),
            ])
            ->find($id);

        if (!$artist) {
            return response()->json(['error' => 'Artist not found.'], 404);
        }

        return response()->json(['data' => $artist]);
    }

    /**
     * List public genres.
     */
    public function genres(): JsonResponse
    {
        $genres = Genre::query()->orderBy('name')->get();

        return response()->json(['data' => $genres]);
    }

    /**
     * Search YouTube music videos using YouTube API key.
     */
    public function youtubeSearch(Request $request, TrackMetaService $trackMeta): JsonResponse
    {
        $query = $request->input('q', 'music hits');

        try {
            return response()->json(['data' => $trackMeta->search(is_string($query) ? $query : 'music hits')]);
        } catch (ConnectionException | RuntimeException $exception) {
            return $this->youtubeUnavailable('search', $exception);
        }
    }

    /**
     * What the public site can offer right now. The "Musiques" tab shows the
     * site's own library, so it only makes sense once at least one non-YouTube
     * track is public (an administrator shared a folder or uploaded files).
     */
    public function capabilities(): JsonResponse
    {
        $hasLibrary = Cache::remember('music:capabilities:library', 60, static fn (): bool => Track::query()
            ->where('visibility', 'public')
            ->where('rights_status', '!=', 'unknown')
            ->where('status', 'ready')
            ->where('source_type', '!=', 'youtube')
            ->exists());

        return response()->json(['data' => ['local_library' => $hasLibrary]]);
    }

    /**
     * List dynamic YouTube Music playlists grouped into titled sections.
     *
     * Each section is fetched live from the YouTube Data API so the frontend
     * never hardcodes category ids. Sections drive the home page (max 5 cards
     * per section, plus a "Voir plus" card). Provider failures return an
     * explicit unavailable response instead of success-shaped empty sections.
     */
    public function playlists(Request $request, YouTubeImportService $youtubeService): JsonResponse
    {
        $configs = [
            ['id' => 'hits-decennie', 'title' => 'Hits par décennie', 'query' => 'hits par décennie musique playlist'],
            ['id' => 'top-charts', 'title' => 'Top Charts', 'query' => 'top charts musique hits playlist'],
            ['id' => 'top-albums', 'title' => 'Top albums', 'query' => 'top albums musique playlist'],
        ];

        $sections = [];

        foreach ($configs as $cfg) {
            try {
                $playlists = $youtubeService->searchPlaylists($cfg['query'], 20);
            } catch (ConnectionException | RuntimeException $exception) {
                return $this->youtubeUnavailable('playlists', $exception);
            }

            $sections[] = [
                'id' => $cfg['id'],
                'title' => $cfg['title'],
                'playlists' => array_values($playlists),
            ];
        }

        return response()->json(['data' => $sections]);
    }

    /**
     * Fetch playlist videos from YouTube Music playlist ID.
     */
    public function playlistVideos(Request $request, YouTubeImportService $youtubeService): JsonResponse
    {
        $playlistId = $request->input('playlistId', 'RDCLAK5uy_ly6s4irLuZAcjEDwJmqcA_UtSipMyGgbQ');
        try {
            $videos = $youtubeService->fetchPlaylistVideos(is_string($playlistId) ? $playlistId : 'RDCLAK5uy_ly6s4irLuZAcjEDwJmqcA_UtSipMyGgbQ');
            return response()->json(['data' => $videos]);
        } catch (ConnectionException | RuntimeException $exception) {
            return $this->youtubeUnavailable('playlist_videos', $exception);
        }
    }

    /**
     * Log the failed provider operation and return no success-shaped fallback data.
     */
    private function youtubeUnavailable(string $operation, ConnectionException | RuntimeException $exception): JsonResponse
    {
        Log::warning('Public Music YouTube provider request failed.', [
            'provider' => 'youtube',
            'operation' => $operation,
            'exception' => $exception::class,
        ]);

        return response()->json([
            'message' => 'The YouTube provider is temporarily unavailable.',
            'code' => 'YOUTUBE_PROVIDER_UNAVAILABLE',
            'details' => ['provider' => 'youtube', 'operation' => $operation],
        ], 503);
    }
}
