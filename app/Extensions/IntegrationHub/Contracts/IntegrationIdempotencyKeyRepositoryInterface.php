<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Contracts;

use App\Extensions\IntegrationHub\Models\IntegrationIdempotencyKey;

interface IntegrationIdempotencyKeyRepositoryInterface
{
    public function findByConnectionAndKey(string $connectionUuid, string $key): ?IntegrationIdempotencyKey;

    public function create(array $attributes): IntegrationIdempotencyKey;

    public function update(IntegrationIdempotencyKey $idempotencyKey, array $attributes): IntegrationIdempotencyKey;

    public function delete(IntegrationIdempotencyKey $idempotencyKey): bool;
}
