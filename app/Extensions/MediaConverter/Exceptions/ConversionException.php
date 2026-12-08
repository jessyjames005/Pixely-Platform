<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Exceptions;

use RuntimeException;

/**
 * Carries a safe public error code without exposing process or source details.
 */
final class ConversionException extends RuntimeException
{
    /**
     * Create an exception with a machine-readable code safe to expose publicly.
     */
    public function __construct(public readonly string $errorCode)
    {
        parent::__construct($errorCode);
    }
}
