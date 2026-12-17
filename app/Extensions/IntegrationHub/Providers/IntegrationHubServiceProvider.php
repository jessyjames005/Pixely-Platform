<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Providers;

use App\Core\Extensions\Contracts\ExtensionStateRepositoryInterface;
use App\Core\Extensions\Enum\ExtensionStatus;
use App\Core\IntegrationHub\IntegrationHubLifecycleManager;
use App\Extensions\IntegrationHub\Connectors\HttpRestConnector;
use App\Extensions\IntegrationHub\Security\SsrfProtector;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use Illuminate\Support\ServiceProvider;

class IntegrationHubServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SsrfProtector::class);
        $this->app->singleton(HttpRestConnector::class);
        $this->app->singleton(IntegrationHubClient::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'integration-hub');

        // Only activate concrete client if extension state is explicitly Enabled
        $isEnabled = false;
        if ($this->app->bound(ExtensionStateRepositoryInterface::class)) {
            $stateRepo = $this->app->make(ExtensionStateRepositoryInterface::class);
            $state = $stateRepo->find('integration-hub');
            if ($state !== null && $state->status === ExtensionStatus::Enabled) {
                $isEnabled = true;
            }
        }

        if ($isEnabled && $this->app->bound(IntegrationHubLifecycleManager::class)) {
            $lifecycleManager = $this->app->make(IntegrationHubLifecycleManager::class);
            $lifecycleManager->activate($this->app->make(IntegrationHubClient::class));
        }
    }
}
