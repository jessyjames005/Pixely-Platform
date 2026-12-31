<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Repositories;

use App\Extensions\IntegrationHub\Contracts\IntegrationIdempotencyKeyRepositoryInterface;
use App\Extensions\IntegrationHub\Models\IntegrationIdempotencyKey;
use Illuminate\Support\Facades\DB;

final class IntegrationIdempotencyKeyRepository implements IntegrationIdempotencyKeyRepositoryInterface
{
    public function findByConnectionAndKey(string $connectionUuid, string $key): ?IntegrationIdempotencyKey
    {
        return IntegrationIdempotencyKey::query()
            ->where('connection_uuid', $connectionUuid)
            ->where('key', $key)
            ->first();
    }

    public function create(array $attributes): IntegrationIdempotencyKey
    {
        return IntegrationIdempotencyKey::query()->create($attributes);
    }

    public function update(IntegrationIdempotencyKey $idempotencyKey, array $attributes): IntegrationIdempotencyKey
    {
        // Composite primary key safeguard: update using explicit query builder conditions
        DB::table('integration_idempotency_keys')
            ->where('connection_uuid', $idempotencyKey->connection_uuid)
            ->where('key', $idempotencyKey->key)
            ->update(array_merge($attributes, ['updated_at' => now()]));

        return $this->findByConnectionAndKey($idempotencyKey->connection_uuid, $idempotencyKey->key);
    }

    public function delete(IntegrationIdempotencyKey $idempotencyKey): bool
    {
        return (bool) DB::table('integration_idempotency_keys')
            ->where('connection_uuid', $idempotencyKey->connection_uuid)
            ->where('key', $idempotencyKey->key)
            ->delete();
    }
}
