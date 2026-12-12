<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter;

use App\Core\Extensions\Capabilities\Contracts\ExtensionRoutesInterface;
use App\Core\Extensions\Contracts\ExtensionInterface;
use App\Core\Extensions\Manifest\ExtensionManifest;
use App\Core\Extensions\Translations\ExtensionTranslatableInterface;

/**
 * Provides public media conversion routes while the extension is enabled.
 */
final class MediaConverterExtension implements ExtensionInterface, ExtensionRoutesInterface, ExtensionTranslatableInterface
{
    /**
     * Describe the public/API surfaces and file location owned by this extension.
     */
    public function manifest(): ExtensionManifest
    {
        return new ExtensionManifest(
            id: 'media-converter',
            name: 'Media Converter',
            version: '1.0.0',
            minimum_kernel_version: '1.0.0',
            class: self::class,
            path: 'app/Extensions/MediaConverter',
            dependencies: [],
            surfaces: ['api', 'public'],
        );
    }

    /**
     * Declare conversion routes, which Core only registers while enabled.
     *
     * @return list<array{file:string}>
     */
    public function routes(): array
    {
        return [['file' => 'app/Extensions/MediaConverter/API/routes.php']];
    }

    /**
     * Declare the extension service provider.
     *
     * @return array<class-string>
     */
    public function providers(): array
    {
        return [
            \App\Extensions\MediaConverter\Providers\MediaConverterServiceProvider::class,
        ];
    }

    /**
     * Leave lifecycle bootstrapping to the platform's extension registrar.
     */
    public function boot(): void
    {
        // Core owns route registration and extension lifecycle handling.
    }

    /**
     * Expose this extension's lang files to the shared translation catalog.
     */
    public function translationsPath(): string
    {
        return base_path('app/Extensions/MediaConverter/lang');
    }
}
