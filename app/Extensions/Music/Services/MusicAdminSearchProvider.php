<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Extensions\Music\Models\Album;
use App\Extensions\Music\Models\Artist;
use App\Extensions\Music\Models\Genre;
use App\Extensions\Music\Models\MusicUser;
use App\Extensions\Music\Models\Track;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches catalog labels and separately permitted account names, never media metadata.
 */
final class MusicAdminSearchProvider implements AdminSearchProviderInterface
{
    /**
     * Return each catalog resource only when its own view permission is granted.
     *
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        // The only Music destination is the main route, whose guard requires this permission.
        if (! $user->can('music.tracks.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);
        $results = [];

        if ($user->can('music.tracks.view')) {
            $results = [
                ...$results,
                ...Track::query()
                    ->select(['id', 'title'])
                    ->where(function (Builder $builder) use ($pattern): void {
                        $builder->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]);
                    })
                    ->orderBy('title')
                    ->limit($limit)
                    ->get()
                    ->map(static fn (Track $track): AdminSearchResult => new AdminSearchResult(
                        type: 'music_track',
                        id: 'music-track:' . $track->getKey(),
                        label: (string) $track->title,
                        destination: '/admin/music',
                    ))
                    ->all(),
            ];
        }

        if ($user->can('music.albums.view')) {
            $results = [
                ...$results,
                ...Album::query()
                    ->select(['id', 'title'])
                    ->where(function (Builder $builder) use ($pattern): void {
                        $builder->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]);
                    })
                    ->orderBy('title')
                    ->limit($limit)
                    ->get()
                    ->map(static fn (Album $album): AdminSearchResult => new AdminSearchResult(
                        type: 'music_album',
                        id: 'music-album:' . $album->getKey(),
                        label: (string) $album->title,
                        destination: '/admin/music',
                    ))
                    ->all(),
            ];
        }

        if ($user->can('music.artists.view')) {
            $results = [
                ...$results,
                ...Artist::query()
                    ->select(['id', 'name'])
                    ->where(function (Builder $builder) use ($pattern): void {
                        $builder->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
                    })
                    ->orderBy('name')
                    ->limit($limit)
                    ->get()
                    ->map(static fn (Artist $artist): AdminSearchResult => new AdminSearchResult(
                        type: 'music_artist',
                        id: 'music-artist:' . $artist->getKey(),
                        label: (string) $artist->name,
                        destination: '/admin/music',
                    ))
                    ->all(),
            ];
        }

        if ($user->can('music.genres.view')) {
            $results = [
                ...$results,
                ...Genre::query()
                    ->select(['id', 'name'])
                    ->where(function (Builder $builder) use ($pattern): void {
                        $builder->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
                    })
                    ->orderBy('name')
                    ->limit($limit)
                    ->get()
                    ->map(static fn (Genre $genre): AdminSearchResult => new AdminSearchResult(
                        type: 'music_genre',
                        id: 'music-genre:' . $genre->getKey(),
                        label: (string) $genre->name,
                        destination: '/admin/music',
                    ))
                    ->all(),
            ];
        }

        if ($user->can('music.users.view')) {
            $results = [
                ...$results,
                ...MusicUser::query()
                    ->select(['id', 'name'])
                    ->where(function (Builder $builder) use ($pattern): void {
                        $builder->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
                    })
                    ->orderBy('name')
                    ->limit($limit)
                    ->get()
                    ->map(static fn (MusicUser $record): AdminSearchResult => new AdminSearchResult(
                        type: 'music_user',
                        id: 'music-user:' . $record->getKey(),
                        label: (string) $record->name,
                        destination: '/admin/music',
                        metadata: ['section' => 'users'],
                    ))
                    ->all(),
            ];
        }

        return array_slice($results, 0, $limit);
    }
}
