<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Repositories;

use App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;

final class IntegrationOutboxMessageRepository implements IntegrationOutboxMessageRepositoryInterface
{
    public function findByUuid(string $uuid): ?IntegrationOutboxMessage
    {
        return IntegrationOutboxMessage::query()->where('uuid', $uuid)->first();
    }

    public function create(array $attributes): IntegrationOutboxMessage
    {
        return IntegrationOutboxMessage::query()->create($attributes);
    }

    public function update(IntegrationOutboxMessage $message, array $attributes): IntegrationOutboxMessage
    {
        $message->update($attributes);
        return $message->fresh();
    }

    public function delete(IntegrationOutboxMessage $message): bool
    {
        return (bool) $message->delete();
    }
}
