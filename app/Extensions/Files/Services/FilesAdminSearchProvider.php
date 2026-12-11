<?php

declare(strict_types=1);

namespace App\Extensions\Files\Services;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\AdminSearch\Support\SearchPattern;
use App\Extensions\Files\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches standalone file records by their original filename only.
 */
final class FilesAdminSearchProvider implements AdminSearchProviderInterface
{
    /**
     * Return filenames the current user is allowed to see.
     *
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('files.view')) {
            return [];
        }

        $pattern = SearchPattern::contains($query);

        return File::query()
            ->select(['id', 'original_name'])
            ->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("original_name LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderBy('original_name')
            ->limit($limit)
            ->get()
            ->map(static fn (File $file): AdminSearchResult => new AdminSearchResult(
                type: 'file',
                id: 'file:' . $file->getKey(),
                label: (string) $file->original_name,
                destination: '/admin/files',
            ))
            ->all();
    }
}
