<?php

/**
 * Lyrics extension class for multi-provider lyrics aggregation, synchronization, and translation.
 */

declare(strict_types=1);

namespace App\Extensions\Lyrics;

use App\Core\Extensions\Capabilities\Contracts\ExtensionNavigationInterface;
use App\Core\Extensions\Capabilities\Contracts\ExtensionRoutesInterface;
use App\Core\Extensions\Capabilities\Contracts\ExtensionSettingsInterface;
use App\Core\Extensions\Configuration\ExtensionConfigurableInterface;
use App\Core\Extensions\Contracts\ExtensionInterface;
use App\Core\Extensions\Manifest\ExtensionManifest;
use App\Core\Extensions\Permissions\ExtensionPermissionsInterface;
use App\Core\Extensions\Translations\ExtensionTranslatableInterface;
use App\Extensions\Lyrics\Providers\LyricsServiceProvider;

final class LyricsExtension implements
    ExtensionConfigurableInterface,
    ExtensionInterface,
    ExtensionNavigationInterface,
    ExtensionPermissionsInterface,
    ExtensionRoutesInterface,
    ExtensionSettingsInterface,
    ExtensionTranslatableInterface
{
    public function manifest(): ExtensionManifest
    {
        return new ExtensionManifest(
            id: 'lyrics',
            name: 'Lyrics',
            version: '1.0.0',
            minimum_kernel_version: '1.0.0',
            class: self::class,
            path: 'app/Extensions/Lyrics',
            dependencies: ['files'],
            surfaces: ['admin', 'api', 'public'],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function navigation(): array
    {
        return [[
            'id' => 'lyrics',
            'label' => 'Lyrics',
            'to' => '/admin/lyrics',
            'icon' => 'mdi-book-open-page-variant-outline',
            'permission' => 'lyrics.view',
            'surface' => 'admin',
            'order' => 110,
            'extensionId' => 'lyrics',
        ]];
    }

    /**
     * @return list<array{file:string}>
     */
    public function routes(): array
    {
        return [['file' => 'app/Extensions/Lyrics/API/routes.php']];
    }

    /**
     * @return array<int, string>
     */
    public function declaredPermissions(): array
    {
        return [
            'lyrics.view',
            'lyrics.manage',
            'lyrics.delete',
        ];
    }

    /**
     * @return array<class-string>
     */
    public function providers(): array
    {
        return [
            LyricsServiceProvider::class,
        ];
    }

    public function boot(): void
    {
        // Nothing to boot.
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function settings(): array
    {
        return [
            'default_provider' => [
                'type' => 'string',
                'label' => 'Default Lyrics Provider',
                'default' => 'lrclib',
            ],
            'enable_ai_translation' => [
                'type' => 'boolean',
                'label' => 'Enable Translation & Romanization',
                'default' => false,
            ],
            'public_provider_allowlist' => [
                'type' => 'string[]',
                'label' => 'Public Lyrics Provider Allowlist',
                'description' => 'Keep empty until public reuse and display rights are documented.',
                'default' => [],
                'options' => ['lrclib', 'netease', 'lyricsovh'],
            ],
        ];
    }

    public function defaultConfiguration(): array
    {
        return [
            'default_provider' => 'lrclib',
            'enable_ai_translation' => false,
            'public_provider_allowlist' => [],
        ];
    }

    public function translationsPath(): string
    {
        return base_path('app/Extensions/Lyrics/lang');
    }
}
