<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches users visible to administrators with the existing users.view permission.
 */
final class UsersSearchProvider implements AdminSearchProviderInterface
{
    /**
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('users.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);

        return User::query()
            ->select(['id', 'name'])
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(static fn (User $record): AdminSearchResult => new AdminSearchResult(
                type: 'user',
                id: 'user:' . $record->getKey(),
                label: (string) $record->name,
                destination: '/admin/users',
            ))
            ->all();
    }
}
