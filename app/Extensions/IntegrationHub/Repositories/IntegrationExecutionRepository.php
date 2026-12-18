<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Repositories;

use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;

final class IntegrationExecutionRepository implements IntegrationExecutionRepositoryInterface
{
    public function findByUuid(string $uuid): ?IntegrationExecution
    {
        return IntegrationExecution::query()->where('uuid', $uuid)->first();
    }

    public function create(array $attributes): IntegrationExecution
    {
        return IntegrationExecution::query()->create($attributes);
    }

    public function update(IntegrationExecution $execution, array $attributes): IntegrationExecution
    {
        $execution->update($attributes);
        return $execution->fresh();
    }

    public function delete(IntegrationExecution $execution): bool
    {
        return (bool) $execution->delete();
    }
}
