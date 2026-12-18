<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Exceptions;

use Exception;

class IdempotencyConflictException extends Exception
{
    public function __construct(string $connectionUuid, string $key)
    {
        parent::__construct(
            sprintf('Idempotency conflict for connection [%s] and key [%s]: request payload differs from original execution.', $connectionUuid, $key)
        );
    }
}
