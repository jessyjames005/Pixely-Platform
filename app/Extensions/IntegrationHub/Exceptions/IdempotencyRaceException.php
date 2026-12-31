<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Exceptions;

use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use RuntimeException;

class IdempotencyRaceException extends RuntimeException
{
    public function __construct(public readonly IntegrationExecution $execution)
    {
        parent::__construct('Concurrent idempotency race resolved.');
    }
}
