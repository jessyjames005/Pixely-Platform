<?php

declare(strict_types=1);

namespace App\Extensions\Gallery\Services;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Extensions\Gallery\Models\Photo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches gallery photo titles without inspecting stored filenames.
 */
final class GalleryAdminSearchProvider implements AdminSearchProviderInterface
{
    /**
     * Return photo titles the current user is allowed to view.
     *
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('gallery.photos.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);

        return Photo::query()
            ->select(['id', 'title'])
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderBy('title')
            ->limit($limit)
            ->get()
            ->map(static fn (Photo $photo): AdminSearchResult => new AdminSearchResult(
                type: 'gallery_photo',
                id: 'gallery-photo:' . $photo->getKey(),
                label: (string) $photo->title,
                destination: '/admin/gallery',
            ))
            ->all();
    }
}
