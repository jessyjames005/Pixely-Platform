<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\Extensions\Manager\ExtensionManager;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Searches the registered extension inventory without exposing paths or configuration.
 */
final class ExtensionsSearchProvider implements AdminSearchProviderInterface
{
    public function __construct(
        private readonly ExtensionManager $extensions,
    ) {
    }

    /**
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('system.extensions.view')) {
            return [];
        }

        $results = [];

        foreach ($this->extensions->all() as $extension) {
            $manifest = $extension->manifest();

            if (! Str::contains($manifest->name . ' ' . $manifest->id, $query, true)) {
                continue;
            }

            $results[] = new AdminSearchResult(
                type: 'extension',
                id: 'extension:' . $manifest->id,
                label: $manifest->name,
                destination: '/admin/extensions',
                metadata: [
                    'version' => $manifest->version,
                    'enabled' => $this->extensions->findState($manifest->id)?->isEnabled() ?? false,
                ],
            );

            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }
}
