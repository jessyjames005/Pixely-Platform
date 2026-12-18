<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Contracts;

use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;

interface ExecutionLifecycleServiceInterface
{
    public function transition(
        IntegrationExecution|string $execution,
        ExecutionStatus|string $targetStatus,
        ?string $cancellationReason = null,
        array $additionalAttributes = []
    ): IntegrationExecution;

    public function canTransition(
        ExecutionStatus|string $fromStatus,
        ExecutionStatus|string $toStatus
    ): bool;
}
