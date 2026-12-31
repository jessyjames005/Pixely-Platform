<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Contracts;

use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;

interface IntegrationOutboxMessageRepositoryInterface
{
    public function findByUuid(string $uuid): ?IntegrationOutboxMessage;

    public function create(array $attributes): IntegrationOutboxMessage;

    public function update(IntegrationOutboxMessage $message, array $attributes): IntegrationOutboxMessage;

    public function delete(IntegrationOutboxMessage $message): bool;
}
