<?php

declare(strict_types=1);

namespace App\Core\IntegrationHub\Providers;

use App\Core\IntegrationHub\DelegatingIntegrationHubClient;
use App\Core\IntegrationHub\IntegrationHubLifecycleManager;
use App\Core\IntegrationHub\NullIntegrationHubClient;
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

        $this->app->singleton(IntegrationHubLifecycleManager::class, function ($app) {
            return new IntegrationHubLifecycleManager($app->make(DelegatingIntegrationHubClient::class));
        });
    }

    public function boot(): void
    {
        // Integration Hub Core service provider bootstrap
    }
}
