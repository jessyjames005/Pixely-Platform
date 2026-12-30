<?php

declare(strict_types=1);

namespace App\Core\IntegrationHub;

use Pixely\SDK\IntegrationHub\Contracts\ConnectionResolverInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;

class IntegrationHubLifecycleManager
{
    private bool $enabled = false;

    public function __construct(
        private readonly DelegatingIntegrationHubClient $delegatingClient,
        private readonly DelegatingConnectionResolver $connectionResolver = new DelegatingConnectionResolver(),
        private readonly DelegatingIntegrationDownloadClient $downloadClient = new DelegatingIntegrationDownloadClient()
    ) {
    }

    public function activate(
        IntegrationHubClientInterface $client,
        ?ConnectionResolverInterface $resolver = null,
        ?IntegrationDownloadClientInterface $downloader = null
    ): void {
        $this->enabled = true;
        $this->delegatingClient->setConcreteClient($client);
        $this->connectionResolver->setConcrete($resolver);
        $this->downloadClient->setConcrete($downloader);
    }

    public function deactivate(): void
    {
        $this->enabled = false;
        $this->delegatingClient->beginDrain();
        // Graceful switch to null client while preserving injected references
        $this->delegatingClient->setConcreteClient(null);
        $this->connectionResolver->setConcrete(null);
        $this->downloadClient->setConcrete(null);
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
