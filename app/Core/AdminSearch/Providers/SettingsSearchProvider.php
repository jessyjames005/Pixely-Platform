<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Searches an allowlist of settings descriptions without reading stored values.
 */
final class SettingsSearchProvider implements AdminSearchProviderInterface
{
    /**
     * @var array<int, array{id: string, label: string, description: string}>
     */
    private const SETTINGS = [
        [
            'id' => 'site-name',
            'label' => 'Site name',
            'description' => 'Platform name and branding',
        ],
        [
            // Match the platform setting key and preserve "language" as a search synonym.
            'id' => 'locale',
            'label' => 'Default locale',
            'description' => 'Platform locale and language',
        ],
    ];

    /**
     * Return setting labels and destinations only, never persisted configuration values.
     *
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('settings.platform.view')) {
            return [];
        }

        $results = [];

        foreach (self::SETTINGS as $setting) {
            if (! Str::contains($setting['label'] . ' ' . $setting['description'], $query, true)) {
                continue;
            }

            $results[] = new AdminSearchResult(
                type: 'setting',
                id: 'setting:' . $setting['id'],
                label: $setting['label'],
                destination: '/admin/settings',
            );

            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }
}
