<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Services\AdminSearchProviderRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the global search route and its explicit Core provider set.
 */
final class AdminSearchServiceProvider extends ServiceProvider
{
    /**
     * Bind only approved Core providers; extension providers can join through the same tag.
     */
    public function register(): void
    {
        $this->app->tag([
            UsersSearchProvider::class,
            RolesSearchProvider::class,
            SettingsSearchProvider::class,
            ExtensionsSearchProvider::class,
            WebsitePagesSearchProvider::class,
            WebsiteMenusSearchProvider::class,
        ], AdminSearchProviderInterface::class);

        $this->app->singleton(
            AdminSearchProviderRegistry::class,
            fn ($app): AdminSearchProviderRegistry => new AdminSearchProviderRegistry(
                $app->tagged(AdminSearchProviderInterface::class),
            ),
        );
    }

    /**
     * Register the authenticated API route under the standard API middleware.
     */
    public function boot(): void
    {
        $this->app['router']
            ->middleware('api')
            ->prefix('api/v1')
            ->group(__DIR__ . '/../routes/api.php');
    }
}
