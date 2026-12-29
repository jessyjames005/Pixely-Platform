<?php

/**
 * Music extension API routes.
 *
 * Exposes public read-only catalog proxy routes under /api/v1/public/music/...
 * and JSON:API administration routes under /api/v1/... (auth:sanctum + permissions).
 */

declare(strict_types=1);

use App\Extensions\Music\Http\Controllers\Api\BlindTestController;
use App\Extensions\Music\Http\Controllers\Api\ChartController;
use App\Extensions\Music\Http\Controllers\Api\MicRoomController;
use App\Extensions\Music\Http\Controllers\Api\MusicController;
use App\Extensions\Music\Http\Controllers\Api\SearchSuggestionController;
use App\Extensions\Music\Http\Controllers\Api\RadioController;
use App\Extensions\Music\Http\Controllers\Api\MusicUserController;
use App\Extensions\Music\Http\Controllers\Api\MusicAuthController;
use App\Extensions\Music\Http\Controllers\Api\TrackMetaController;
use App\Extensions\Music\Http\Controllers\Api\UserPlaylistController;
use App\Extensions\Music\Http\Controllers\PublicMusicController;
use Illuminate\Support\Facades\Route;
use LaravelJsonApi\Laravel\Facades\JsonApiRoute;
use LaravelJsonApi\Laravel\Routing\ResourceRegistrar;

/**
 * Public read-only endpoints with throttling and ID constraints.
 */
Route::prefix('public/music')->middleware('throttle:120,1')->group(function (): void {
    Route::post('/auth/register', [MusicAuthController::class, 'register']);
    Route::get('/tracks', [PublicMusicController::class, 'tracks']);
    Route::get('/tracks/{id}', [PublicMusicController::class, 'trackDetails'])->whereNumber('id');
    Route::get('/albums', [PublicMusicController::class, 'albums']);
    Route::get('/albums/{id}', [PublicMusicController::class, 'albumDetails'])->whereNumber('id');
    Route::get('/artists', [PublicMusicController::class, 'artists']);
    Route::get('/artists/{id}', [PublicMusicController::class, 'artistDetails'])->whereNumber('id');
    Route::get('/genres', [PublicMusicController::class, 'genres']);
    // A search costs YouTube quota: a tighter limit than the rest of the public API.
    Route::get('/youtube-search', [PublicMusicController::class, 'youtubeSearch'])->middleware('throttle:20,1');
    Route::get('/charts/tracks', [ChartController::class, 'tracks'])->middleware('throttle:30,1,music-chart-tracks');
    Route::get('/charts/albums', [ChartController::class, 'albums'])->middleware('throttle:30,1,music-chart-albums');
    Route::get('/radios/{id}/now', [RadioController::class, 'now'])->middleware('throttle:60,1,music-radio-now');
    Route::get('/radios/{id}/podcasts', [RadioController::class, 'podcasts'])->middleware('throttle:30,1,music-radio-podcasts');
    Route::get('/radios', [RadioController::class, 'index'])->middleware('throttle:30,1,music-radios');
    Route::get('/search-suggestions', SearchSuggestionController::class)->middleware('throttle:120,1');
    Route::get('/blindtest', BlindTestController::class)->middleware('throttle:10,1,music-blindtest');
    Route::controller(MicRoomController::class)->prefix('mic-rooms')->group(function (): void {
        Route::post('/', 'create')->middleware('throttle:10,1,mic-create');
        Route::post('/{code}/join', 'join')->middleware('throttle:20,1,mic-join');
        // Four phones behind one address poll twice a second in total at most.
        Route::post('/{code}/voice', 'voice')->middleware('throttle:600,1,mic-voice');
        Route::post('/{code}/sync', 'sync')->middleware('throttle:120,1,mic-sync');
    });
    Route::get('/capabilities', [PublicMusicController::class, 'capabilities']);
    Route::get('/playlists', [PublicMusicController::class, 'playlists']);
    Route::get('/playlist-videos', [PublicMusicController::class, 'playlistVideos']);
});

/**
 * JSON:API administration routes.
 */
// Display metadata of videos (clean title/artist, duration, year), signed-in listeners only.
Route::get('me/music/track-meta', [TrackMetaController::class, 'index'])
    ->middleware(['auth:sanctum', 'surface:user', 'throttle:30,1']);

// Personal playlists: reserved to the signed-in listener who owns them.
Route::middleware(['auth:sanctum', 'surface:user', 'throttle:60,1'])
    ->prefix('me/music/playlists')
    ->group(function (): void {
        Route::get('/', [UserPlaylistController::class, 'index']);
        Route::post('/', [UserPlaylistController::class, 'store']);
        Route::get('/{playlist}', [UserPlaylistController::class, 'show'])->whereNumber('playlist');
        Route::patch('/{playlist}', [UserPlaylistController::class, 'update'])->whereNumber('playlist');
        Route::delete('/{playlist}', [UserPlaylistController::class, 'destroy'])->whereNumber('playlist');
        Route::post('/{playlist}/items', [UserPlaylistController::class, 'addItem'])->whereNumber('playlist');
        Route::delete('/{playlist}/items/{item}', [UserPlaylistController::class, 'removeItem'])
            ->whereNumber(['playlist', 'item']);
    });

JsonApiRoute::server('v1')->middleware('auth:sanctum')->resources(
    function (ResourceRegistrar $server): void {
        $server->resource('music-tracks', MusicController::class)->middleware([
            'index' => 'permission:music.tracks.view',
            'show' => 'permission:music.tracks.view',
            'store' => 'permission:music.tracks.manage',
            'update' => 'permission:music.tracks.manage',
            'destroy' => 'permission:music.tracks.delete',
        ]);
        $server->resource('music-albums', MusicController::class)->middleware([
            'index' => 'permission:music.albums.view',
            'show' => 'permission:music.albums.view',
            'store' => 'permission:music.albums.manage',
            'update' => 'permission:music.albums.manage',
            'destroy' => 'permission:music.albums.delete',
        ]);
        $server->resource('music-artists', MusicController::class)->middleware([
            'index' => 'permission:music.artists.view',
            'show' => 'permission:music.artists.view',
            'store' => 'permission:music.artists.manage',
            'update' => 'permission:music.artists.manage',
            'destroy' => 'permission:music.artists.delete',
        ]);
        $server->resource('music-genres', MusicController::class)->middleware([
            'index' => 'permission:music.genres.view',
            'show' => 'permission:music.genres.view',
            'store' => 'permission:music.genres.manage',
            'update' => 'permission:music.genres.manage',
            'destroy' => 'permission:music.genres.delete',
        ]);
        $server->resource('music-users', MusicUserController::class)->middleware([
            'index' => 'permission:music.users.view',
            'show' => 'permission:music.users.view',
            'store' => 'permission:music.users.manage',
            'update' => 'permission:music.users.manage',
            'destroy' => 'permission:music.users.delete',
        ]);
    },
);
