<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Core\Websites\Persistence\Models\PageRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches page titles and slugs using the existing website.pages.view permission.
 */
final class WebsitePagesSearchProvider implements AdminSearchProviderInterface
{
    /**
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('website.pages.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);

        return PageRecord::query()
            ->select(['id', 'title', 'slug', 'status'])
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderBy('title')
            ->limit($limit)
            ->get()
            ->map(static fn (PageRecord $record): AdminSearchResult => new AdminSearchResult(
                type: 'website_page',
                id: 'website-page:' . $record->getKey(),
                label: (string) $record->title,
                destination: '/admin/website/pages',
                metadata: ['status' => (string) $record->status],
            ))
            ->all();
    }
}
