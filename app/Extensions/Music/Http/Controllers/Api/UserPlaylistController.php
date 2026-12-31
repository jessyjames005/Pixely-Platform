<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use App\Extensions\Music\Models\UserPlaylist;
use App\Extensions\Music\Models\UserPlaylistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Personal playlists of the signed-in listener.
 *
 * Every query is scoped to the authenticated user: a playlist that belongs to
 * somebody else is indistinguishable from a missing one (404).
 */
final class UserPlaylistController
{
    public function index(Request $request): JsonResponse
    {
        $playlists = UserPlaylist::query()
            ->where('user_id', $request->user()->getKey())
            ->withCount('items')
            ->addSelect(['cover_url' => UserPlaylistItem::query()
                ->select('artwork_url')
                ->whereColumn('playlist_id', 'music_user_playlists.id')
                ->orderBy('position')
                ->orderBy('id')
                ->limit(1)])
            ->orderByDesc('updated_at')
            ->get()
            ->map(static fn (UserPlaylist $playlist): array => self::summary($playlist));

        return response()->json(['data' => $playlists]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
        ])->validate();

        $userId = $request->user()->getKey();

        if (UserPlaylist::query()->where('user_id', $userId)->count() >= UserPlaylist::MAX_PER_USER) {
            throw ValidationException::withMessages(['name' => ['You reached the maximum number of playlists.']]);
        }

        $playlist = UserPlaylist::create(['user_id' => $userId, 'name' => trim($data['name'])]);
        $playlist->loadCount('items');

        return response()->json(['data' => self::summary($playlist)], 201);
    }

    public function show(Request $request, int $playlist): JsonResponse
    {
        $model = $this->ownedPlaylist($request, $playlist)->load('items');

        return response()->json([
            'data' => self::summary($model->loadCount('items')) + [
                'items' => $model->items->map(static fn (UserPlaylistItem $item): array => self::item($item))->all(),
            ],
        ]);
    }

    public function update(Request $request, int $playlist): JsonResponse
    {
        $model = $this->ownedPlaylist($request, $playlist);
        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
        ])->validate();

        $model->update(['name' => trim($data['name'])]);

        return response()->json(['data' => self::summary($model->loadCount('items'))]);
    }

    public function destroy(Request $request, int $playlist): JsonResponse
    {
        $this->ownedPlaylist($request, $playlist)->delete();

        return response()->json(null, 204);
    }

    public function addItem(Request $request, int $playlist): JsonResponse
    {
        $model = $this->ownedPlaylist($request, $playlist);
        $data = Validator::make($request->all(), [
            'youtube_video_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{6,32}$/'],
            'title' => ['required', 'string', 'max:255'],
            'artist' => ['nullable', 'string', 'max:255'],
            'artwork_url' => ['nullable', 'url', 'max:2048'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:86400000'],
        ])->validate();

        $existing = $model->items()->where('youtube_video_id', $data['youtube_video_id'])->first();

        if ($existing !== null) {
            return response()->json([
                'data' => self::item($existing),
                'meta' => ['already_in_playlist' => true],
            ], 200);
        }

        if ($model->items()->count() >= UserPlaylist::MAX_ITEMS) {
            throw ValidationException::withMessages(['youtube_video_id' => ['This playlist is full.']]);
        }

        $item = $model->items()->create($data + [
            'position' => (int) $model->items()->max('position') + 1,
        ]);
        $model->touch();

        return response()->json([
            'data' => self::item($item),
            'meta' => ['already_in_playlist' => false],
        ], 201);
    }

    public function removeItem(Request $request, int $playlist, int $item): JsonResponse
    {
        $model = $this->ownedPlaylist($request, $playlist);
        $deleted = $model->items()->whereKey($item)->delete();

        abort_if($deleted === 0, 404);
        $model->touch();

        return response()->json(null, 204);
    }

    private function ownedPlaylist(Request $request, int $id): UserPlaylist
    {
        return UserPlaylist::query()
            ->where('user_id', $request->user()->getKey())
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private static function summary(UserPlaylist $playlist): array
    {
        return [
            'id' => $playlist->getKey(),
            'name' => $playlist->name,
            'items_count' => (int) ($playlist->items_count ?? 0),
            'cover_url' => $playlist->getAttribute('cover_url'),
            'updated_at' => $playlist->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(UserPlaylistItem $item): array
    {
        return [
            'id' => $item->getKey(),
            'youtube_video_id' => $item->youtube_video_id,
            'title' => $item->title,
            'artist' => $item->artist,
            'artwork_url' => $item->artwork_url,
            'duration_ms' => $item->duration_ms,
            'position' => $item->position,
        ];
    }
}
