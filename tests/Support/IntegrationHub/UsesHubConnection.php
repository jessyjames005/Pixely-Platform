<?php

declare(strict_types=1);

namespace Tests\Support\IntegrationHub;

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Core\IntegrationHub\IntegrationHubLifecycleManager;
use App\Extensions\IntegrationHub\Connectors\HttpRestConnector;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use App\Extensions\IntegrationHub\Security\SsrfProtector;
use App\Extensions\IntegrationHub\Services\ConnectionResolver;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use Illuminate\Support\Str;

/** For tests of business extensions: a live Hub with one connection and no DNS lookup. */
trait UsesHubConnection
{
    /** @param array<string, string>|null $credentials */
    protected function useHubConnection(string $key, string $baseUrl, ?array $credentials = null): IntegrationConnection
    {
        app(ExtensionMigrationRunner::class)->migrate('integration-hub');
        app()->register(IntegrationHubServiceProvider::class);
        app()->instance(SsrfProtector::class, new class () extends SsrfProtector {
            public function validateAndResolve(string $url, bool $allowPrivateNetwork = false): array
            {
                return [
                    'url' => $url,
                    'host' => (string) parse_url($url, PHP_URL_HOST),
                    'port' => 443,
                    'ip' => '93.184.216.34',
                ];
            }
        });
        app()->forgetInstance(HttpRestConnector::class);
        app()->forgetInstance(IntegrationHubClient::class);
        app(IntegrationHubLifecycleManager::class)->activate(
            app(IntegrationHubClient::class),
            app(ConnectionResolver::class),
        );

        return IntegrationConnection::create([
            'uuid' => (string) Str::uuid(),
            'name' => $key,
            'base_url' => $baseUrl,
            'connector_type' => 'http_rest',
            'consumer_key' => $key,
            'credentials' => $credentials,
            'is_active' => true,
        ]);
    }
}
