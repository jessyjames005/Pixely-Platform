<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Contracts;

use App\Extensions\IntegrationHub\Models\IntegrationExecutionCurrentAttempt;

interface IntegrationExecutionCurrentAttemptRepositoryInterface
{
    public function findByExecutionUuid(string $executionUuid): ?IntegrationExecutionCurrentAttempt;

    public function upsert(array $attributes): IntegrationExecutionCurrentAttempt;

    public function delete(string $executionUuid): bool;
}
