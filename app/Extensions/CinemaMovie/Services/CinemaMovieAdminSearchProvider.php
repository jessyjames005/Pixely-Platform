<?php

declare(strict_types=1);

namespace App\Extensions\CinemaMovie\Services;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Extensions\CinemaMovie\Models\CinemaUser;
use App\Extensions\CinemaMovie\Models\GenreTranslation;
use App\Extensions\CinemaMovie\Models\Movie;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches catalog labels and separately permitted account names only.
 */
final class CinemaMovieAdminSearchProvider implements AdminSearchProviderInterface
{
    /**
     * Return safe resource labels under their own view permission and route guard.
     *
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('cinema-movie.movies.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);

        $movies = Movie::query()
            ->select('cinema_movies.id')
            ->selectRaw(
                'COALESCE(('
                . 'SELECT MIN(title) FROM cinema_movie_translations '
                . 'WHERE movie_id = cinema_movies.id AND title LIKE ? ESCAPE \'!\'), '
                . 'original_title) AS label',
                [$pattern],
            )
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("original_title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('translations', static function (Builder $translations) use ($pattern): void {
                        $translations->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]);
                    });
            })
            ->orderBy('label')
            ->limit($limit)
            ->get()
            ->map(static fn (Movie $movie): AdminSearchResult => new AdminSearchResult(
                type: 'cinema_movie',
                id: 'cinema-movie:' . $movie->getKey(),
                label: (string) $movie->label,
                destination: '/admin/cinema-movie',
            ))
            ->all();

        $genres = GenreTranslation::query()
            ->selectRaw('genre_id, MIN(name) AS name')
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->groupBy('genre_id')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(static fn (GenreTranslation $genre): AdminSearchResult => new AdminSearchResult(
                type: 'cinema_genre',
                id: 'cinema-genre:' . $genre->genre_id,
                label: (string) $genre->name,
                destination: '/admin/cinema-movie',
            ))
            ->all();

        $users = [];

        if ($user->can('cinema-movie.users.view')) {
            $users = CinemaUser::query()
                ->select(['id', 'name'])
                ->where(function (Builder $builder) use ($pattern): void {
                    $builder->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
                })
                ->orderBy('name')
                ->limit($limit)
                ->get()
                ->map(static fn (CinemaUser $record): AdminSearchResult => new AdminSearchResult(
                    type: 'cinema_user',
                    id: 'cinema-user:' . $record->getKey(),
                    label: (string) $record->name,
                    destination: '/admin/cinema-movie',
                    metadata: ['section' => 'users'],
                ))
                ->all();
        }

        return array_slice([...$movies, ...$genres, ...$users], 0, $limit);
    }
}
