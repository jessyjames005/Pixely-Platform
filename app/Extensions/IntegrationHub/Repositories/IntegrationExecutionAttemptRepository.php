<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Repositories;

use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Models\IntegrationExecutionAttempt;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class IntegrationExecutionAttemptRepository implements IntegrationExecutionAttemptRepositoryInterface
{
    public function findByExecutionAndId(string $executionUuid, int $id): ?IntegrationExecutionAttempt
    {
        return IntegrationExecutionAttempt::query()
            ->where('execution_uuid', $executionUuid)
            ->where('id', $id)
            ->first();
    }

    public function getByExecutionUuid(string $executionUuid): Collection
    {
        return IntegrationExecutionAttempt::query()
            ->where('execution_uuid', $executionUuid)
            ->orderBy('id')
            ->get();
    }

    public function create(array $attributes): IntegrationExecutionAttempt
    {
        return IntegrationExecutionAttempt::query()->create($attributes);
    }

    public function update(IntegrationExecutionAttempt $attempt, array $attributes): IntegrationExecutionAttempt
    {
        // Composite primary key safeguard: update using explicit query builder conditions
        DB::table('integration_execution_attempts')
            ->where('execution_uuid', $attempt->execution_uuid)
            ->where('id', $attempt->id)
            ->update(array_merge($attributes, ['updated_at' => now()]));

        return $this->findByExecutionAndId($attempt->execution_uuid, $attempt->id);
    }

    public function delete(IntegrationExecutionAttempt $attempt): bool
    {
        return (bool) DB::table('integration_execution_attempts')
            ->where('execution_uuid', $attempt->execution_uuid)
            ->where('id', $attempt->id)
            ->delete();
    }
}
