<?php

declare(strict_types=1);

return [
    App\Core\Auth\Providers\AuthServiceProvider::class,
    // Global search owns its explicit Core provider registry and API route.
    App\Core\AdminSearch\Providers\AdminSearchServiceProvider::class,
    App\Core\Extensions\Providers\ExtensionManagementServiceProvider::class,
    App\Core\IntegrationHub\Providers\PlatformIntegrationHubServiceProvider::class,
    App\Core\Providers\PixelyServiceProvider::class,
    App\Core\Registry\Providers\RegistryServiceProvider::class,
    App\Core\Surface\Providers\SurfaceServiceProvider::class,
    App\Core\Roles\Providers\RoleServiceProvider::class,
    App\Core\Settings\Providers\SettingsServiceProvider::class,
    App\Core\Tooling\Providers\ToolingServiceProvider::class,
    App\Core\Translations\Providers\CoreTranslationsServiceProvider::class,
    App\Core\Updates\Providers\UpdateServiceProvider::class,
    App\Core\Updates\Providers\UpdateArtifactServiceProvider::class,
    App\Core\Users\Providers\UserServiceProvider::class,
    App\Core\Websites\Providers\WebsiteEngineServiceProvider::class,
    App\Providers\AppServiceProvider::class,
    App\Providers\ExtensionServiceProvider::class,
    ...(class_exists(\Laravel\Telescope\TelescopeApplicationServiceProvider::class)
        ? [App\Providers\TelescopeServiceProvider::class]
        : []),
];
