<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

/**
 * Searches role names only for users with the existing roles.view permission.
 */
final class RolesSearchProvider implements AdminSearchProviderInterface
{
    /**
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('roles.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);

        return Role::query()
            ->select(['id', 'name'])
            ->where('guard_name', 'web')
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(static fn (Role $record): AdminSearchResult => new AdminSearchResult(
                type: 'role',
                id: 'role:' . $record->getKey(),
                label: (string) $record->name,
                destination: '/admin/roles',
            ))
            ->all();
    }
}
