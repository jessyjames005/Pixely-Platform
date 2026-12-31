<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Providers;

use App\Core\Extensions\Contracts\ExtensionStateRepositoryInterface;
use App\Core\Extensions\Enum\ExtensionStatus;
use App\Core\IntegrationHub\IntegrationHubLifecycleManager;
use App\Extensions\IntegrationHub\Connectors\HttpRestConnector;
use App\Extensions\IntegrationHub\Security\SsrfProtector;
use App\Extensions\IntegrationHub\Services\ConnectionResolver;
use App\Extensions\IntegrationHub\Services\IntegrationDownloadClient;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use App\Extensions\IntegrationHub\Contracts\ExecutionLifecycleServiceInterface;
use App\Extensions\IntegrationHub\Services\ExecutionLifecycleService;
use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Services\ExecutionSubmissionService;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationIdempotencyKeyRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionCurrentAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use App\Extensions\IntegrationHub\Services\OutboxDispatcherService;
use App\Extensions\IntegrationHub\Repositories\IntegrationExecutionRepository;
use App\Extensions\IntegrationHub\Repositories\IntegrationIdempotencyKeyRepository;
use App\Extensions\IntegrationHub\Repositories\IntegrationExecutionAttemptRepository;
use App\Extensions\IntegrationHub\Repositories\IntegrationExecutionCurrentAttemptRepository;
use App\Extensions\IntegrationHub\Repositories\IntegrationOutboxMessageRepository;
use Illuminate\Support\ServiceProvider;

class IntegrationHubServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SsrfProtector::class);
        $this->app->singleton(HttpRestConnector::class);
        $this->app->singleton(IntegrationHubClient::class);

        $this->app->bind(ExecutionLifecycleServiceInterface::class, ExecutionLifecycleService::class);
        $this->app->bind(ExecutionSubmissionServiceInterface::class, ExecutionSubmissionService::class);
        $this->app->bind(IntegrationExecutionRepositoryInterface::class, IntegrationExecutionRepository::class);
        $this->app->bind(IntegrationIdempotencyKeyRepositoryInterface::class, IntegrationIdempotencyKeyRepository::class);
        $this->app->bind(IntegrationExecutionAttemptRepositoryInterface::class, IntegrationExecutionAttemptRepository::class);
        $this->app->bind(IntegrationExecutionCurrentAttemptRepositoryInterface::class, IntegrationExecutionCurrentAttemptRepository::class);
        $this->app->bind(IntegrationOutboxMessageRepositoryInterface::class, IntegrationOutboxMessageRepository::class);
        $this->app->bind(OutboxDispatcherServiceInterface::class, OutboxDispatcherService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'integration-hub');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Extensions\IntegrationHub\Console\Commands\DispatchOutboxCommand::class,
                \App\Extensions\IntegrationHub\Console\Commands\VaultCommand::class,
            ]);
        }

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
            $lifecycleManager->activate(
                $this->app->make(IntegrationHubClient::class),
                $this->app->make(ConnectionResolver::class),
                $this->app->make(IntegrationDownloadClient::class)
            );
        }
    }
}
