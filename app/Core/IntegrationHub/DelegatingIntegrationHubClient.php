<?php

declare(strict_types=1);

namespace App\Core\IntegrationHub;

use Pixely\SDK\IntegrationHub\Contracts\IntegrationAvailability;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDispatchResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationError;
use Throwable;

class DelegatingIntegrationHubClient implements IntegrationHubClientInterface
{
    private ?IntegrationHubClientInterface $concreteClient = null;
    private readonly NullIntegrationHubClient $nullClient;
    private int $activeCalls = 0;
    private bool $draining = false;

    public function __construct(?NullIntegrationHubClient $nullClient = null)
    {
        $this->nullClient = $nullClient ?? new NullIntegrationHubClient();
    }

    public function setConcreteClient(?IntegrationHubClientInterface $client): void
    {
        $this->concreteClient = $client;
    }

    public function getConcreteClient(): ?IntegrationHubClientInterface
    {
        return $this->concreteClient;
    }

    public function isConcreteActive(): bool
    {
        return $this->concreteClient !== null;
    }

    public function beginDrain(): void
    {
        $this->draining = true;
    }

    public function isDraining(): bool
    {
        return $this->draining;
    }

    public function getActiveCallsCount(): int
    {
        return $this->activeCalls;
    }

    public function dispatch(IntegrationRequest $request): IntegrationDispatchResult
    {
        $client = $this->concreteClient ?? $this->nullClient;

        $this->activeCalls++;
        try {
            return $client->dispatch($request);
        } catch (Throwable $e) {
            return IntegrationDispatchResult::refused(
                new IntegrationError(
                    code: 'DISPATCH_EXCEPTION',
                    message: $e->getMessage()
                )
            );
        } finally {
            $this->activeCalls--;
        }
    }

    public function availability(): IntegrationAvailability
    {
        $client = $this->concreteClient ?? $this->nullClient;
        return $client->availability();
    }
}
