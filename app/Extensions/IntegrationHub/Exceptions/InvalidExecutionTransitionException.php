<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Exceptions;

use Exception;

class InvalidExecutionTransitionException extends Exception
{
    public function __construct(string $from, string $to, string $executionUuid = '')
    {
        $message = sprintf(
            'Invalid execution status transition from [%s] to [%s]%s.',
            $from,
            $to,
            $executionUuid !== '' ? " for execution [{$executionUuid}]" : ''
        );

        parent::__construct($message);
    }
}
