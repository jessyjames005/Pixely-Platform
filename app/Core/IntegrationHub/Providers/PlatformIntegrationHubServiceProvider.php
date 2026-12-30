<?php

declare(strict_types=1);

namespace App\Core\IntegrationHub\Providers;

use App\Core\IntegrationHub\DelegatingConnectionResolver;
use App\Core\IntegrationHub\DelegatingIntegrationDownloadClient;
use App\Core\IntegrationHub\DelegatingIntegrationHubClient;
use App\Core\IntegrationHub\IntegrationHubLifecycleManager;
use App\Core\IntegrationHub\NullIntegrationHubClient;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionResolverInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;
use Illuminate\Support\ServiceProvider;

class PlatformIntegrationHubServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NullIntegrationHubClient::class, function () {
            return new NullIntegrationHubClient();
        });

        $this->app->singleton(DelegatingIntegrationHubClient::class, function ($app) {
            return new DelegatingIntegrationHubClient($app->make(NullIntegrationHubClient::class));
        });

        $this->app->singleton(IntegrationHubClientInterface::class, function ($app) {
            return $app->make(DelegatingIntegrationHubClient::class);
        });

        $this->app->singleton(DelegatingConnectionResolver::class);
        $this->app->singleton(ConnectionResolverInterface::class, fn ($app) => $app->make(DelegatingConnectionResolver::class));

        $this->app->singleton(DelegatingIntegrationDownloadClient::class);
        $this->app->singleton(
            IntegrationDownloadClientInterface::class,
            fn ($app) => $app->make(DelegatingIntegrationDownloadClient::class)
        );

        $this->app->singleton(IntegrationHubLifecycleManager::class, function ($app) {
            return new IntegrationHubLifecycleManager(
                $app->make(DelegatingIntegrationHubClient::class),
                $app->make(DelegatingConnectionResolver::class),
                $app->make(DelegatingIntegrationDownloadClient::class)
            );
        });
    }

    public function boot(): void
    {
        // Integration Hub Core service provider bootstrap
    }
}
