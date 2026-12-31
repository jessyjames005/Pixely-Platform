<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Repositories;

use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionCurrentAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Models\IntegrationExecutionCurrentAttempt;

final class IntegrationExecutionCurrentAttemptRepository implements IntegrationExecutionCurrentAttemptRepositoryInterface
{
    public function findByExecutionUuid(string $executionUuid): ?IntegrationExecutionCurrentAttempt
    {
        return IntegrationExecutionCurrentAttempt::query()
            ->where('execution_uuid', $executionUuid)
            ->first();
    }

    public function upsert(array $attributes): IntegrationExecutionCurrentAttempt
    {
        IntegrationExecutionCurrentAttempt::query()->updateOrCreate(
            ['execution_uuid' => $attributes['execution_uuid']],
            $attributes
        );

        return $this->findByExecutionUuid($attributes['execution_uuid']);
    }

    public function delete(string $executionUuid): bool
    {
        $current = $this->findByExecutionUuid($executionUuid);
        if ($current === null) {
            return false;
        }

        return (bool) $current->delete();
    }
}
