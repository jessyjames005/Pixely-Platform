<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Contracts;

use App\Extensions\IntegrationHub\Models\IntegrationExecution;

interface IntegrationExecutionRepositoryInterface
{
    public function findByUuid(string $uuid): ?IntegrationExecution;

    public function create(array $attributes): IntegrationExecution;

    public function update(IntegrationExecution $execution, array $attributes): IntegrationExecution;

    public function delete(IntegrationExecution $execution): bool;
}
