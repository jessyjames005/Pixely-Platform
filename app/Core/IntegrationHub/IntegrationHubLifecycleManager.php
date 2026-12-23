<?php

declare(strict_types=1);

namespace App\Core\IntegrationHub;

use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;

class IntegrationHubLifecycleManager
{
    private bool $enabled = false;

    public function __construct(
        private readonly DelegatingIntegrationHubClient $delegatingClient
    ) {
    }

    public function activate(IntegrationHubClientInterface $client): void
    {
        $this->enabled = true;
        $this->delegatingClient->setConcreteClient($client);
    }

    public function deactivate(): void
    {
        $this->enabled = false;
        $this->delegatingClient->beginDrain();
        // Graceful switch to null client while preserving injected references
        $this->delegatingClient->setConcreteClient(null);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getDelegatingClient(): DelegatingIntegrationHubClient
    {
        return $this->delegatingClient;
    }
}
