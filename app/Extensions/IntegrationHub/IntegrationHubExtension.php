<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub;

use App\Core\Extensions\Capabilities\Contracts\ExtensionNavigationInterface;
use App\Core\Extensions\Capabilities\Contracts\ExtensionRoutesInterface;
use App\Core\Extensions\Capabilities\Contracts\ExtensionSettingsInterface;
use App\Core\Extensions\Configuration\ExtensionConfigurableInterface;
use App\Core\Extensions\Contracts\ExtensionInterface;
use App\Core\Extensions\Manifest\ExtensionManifest;
use App\Core\Extensions\Permissions\ExtensionPermissionsInterface;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;

final class IntegrationHubExtension implements
    ExtensionInterface,
    ExtensionNavigationInterface,
    ExtensionRoutesInterface,
    ExtensionPermissionsInterface,
    ExtensionSettingsInterface,
    ExtensionConfigurableInterface
{
    public function manifest(): ExtensionManifest
    {
        return new ExtensionManifest(
            id: 'integration-hub',
            name: 'IntegrationHub',
            version: '1.2.0',
            minimum_kernel_version: '1.0.0',
            class: self::class,
            path: 'app/Extensions/IntegrationHub',
            dependencies: [],
            surfaces: ['admin', 'api'],
        );
    }

    /**
     * @return array<int, string>
     */
    public function declaredPermissions(): array
    {
        return [
            'integration-hub.connections.view',
            'integration-hub.connections.manage',
            'integration-hub.connections.delete',
            'integration-hub.connections.private-network',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function navigation(): array
    {
        return [[
            'id' => 'integration-hub',
            'label' => 'Integration Hub',
            'to' => '/admin/integration-hub',
            'icon' => 'mdi-api',
            'permission' => 'integration-hub.connections.view',
            'surface' => 'admin',
            'order' => 80,
            'extensionId' => 'integration-hub',
        ]];
    }

    /**
     * @return list<array{file:string}>
     */
    public function routes(): array
    {
        return [['file' => 'app/Extensions/IntegrationHub/API/routes.php']];
    }

    public function providers(): array
    {
        return [
            IntegrationHubServiceProvider::class,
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
            'max_timeout' => [
                'type' => 'integer',
                'label' => 'Maximum HTTP timeout (seconds)',
                'default' => 30,
            ],
        ];
    }

    public function defaultConfiguration(): array
    {
        return array_map(
            static fn (array $setting): mixed => $setting['default'],
            $this->settings(),
        );
    }
}
