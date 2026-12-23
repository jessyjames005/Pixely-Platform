<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Contracts;

use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Illuminate\Support\Collection;

interface OutboxDispatcherServiceInterface
{
    /**
     * Claim eligible pending or retrying outbox messages atomically with a worker lease.
     *
     * @return Collection<int, IntegrationOutboxMessage>
     */
    public function claimBatch(int $limit = 10, ?string $workerToken = null): Collection;

    /**
     * Dispatch a claimed outbox message through the IntegrationHubClient.
     */
    public function dispatch(IntegrationOutboxMessage $message, string $workerToken): bool;

    /**
     * Recover expired running leases back to pending or retrying.
     */
    public function recoverExpiredLeases(): int;
}
