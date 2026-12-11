<?php

declare(strict_types=1);

namespace App\Extensions\Lyrics\Services;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Extensions\Lyrics\Models\Lyric;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches lyric artist/title metadata without selecting lyric text or timings.
 */
final class LyricsAdminSearchProvider implements AdminSearchProviderInterface
{
    /**
     * Return metadata for lyric records visible to the current user.
     *
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('lyrics.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);

        return Lyric::query()
            ->select(['id', 'artist', 'title', 'source'])
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("artist LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderBy('artist')
            ->orderBy('title')
            ->limit($limit)
            ->get()
            ->map(static fn (Lyric $lyric): AdminSearchResult => new AdminSearchResult(
                type: 'lyric',
                id: 'lyric:' . $lyric->getKey(),
                label: (string) $lyric->title . ' — ' . (string) $lyric->artist,
                destination: '/admin/lyrics',
                metadata: ['source' => (string) $lyric->source],
            ))
            ->all();
    }
}
