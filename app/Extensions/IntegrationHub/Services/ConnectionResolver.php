<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionResolverInterface;

final class ConnectionResolver implements ConnectionResolverInterface
{
    public function resolve(string $key): ?ConnectionReference
    {
        $connection = IntegrationConnection::query()
            ->where('consumer_key', $key)
            ->where('is_active', true)
            ->first();

        return $connection === null
            ? null
            : new ConnectionReference($connection->uuid, $connection->connector_type);
    }
}
