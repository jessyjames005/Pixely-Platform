<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Core\Websites\Persistence\Models\MenuRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches menu names and codes using the existing website.menus.view permission.
 */
final class WebsiteMenusSearchProvider implements AdminSearchProviderInterface
{
    /**
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('website.menus.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);

        return MenuRecord::query()
            ->select(['id', 'name', 'code'])
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("code LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(static fn (MenuRecord $record): AdminSearchResult => new AdminSearchResult(
                type: 'website_menu',
                id: 'website-menu:' . $record->getKey(),
                label: (string) $record->name,
                destination: '/admin/website/menus',
            ))
            ->all();
    }
}
