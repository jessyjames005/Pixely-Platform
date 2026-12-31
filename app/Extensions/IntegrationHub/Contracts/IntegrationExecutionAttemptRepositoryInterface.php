<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Contracts;

use App\Extensions\IntegrationHub\Models\IntegrationExecutionAttempt;
use Illuminate\Database\Eloquent\Collection;

interface IntegrationExecutionAttemptRepositoryInterface
{
    public function findByExecutionAndId(string $executionUuid, int $id): ?IntegrationExecutionAttempt;

    public function getByExecutionUuid(string $executionUuid): Collection;

    public function create(array $attributes): IntegrationExecutionAttempt;

    public function update(IntegrationExecutionAttempt $attempt, array $attributes): IntegrationExecutionAttempt;

    public function delete(IntegrationExecutionAttempt $attempt): bool;
}
