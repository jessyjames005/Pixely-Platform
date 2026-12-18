<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

use InvalidArgumentException;

readonly class ExecutionReference
{
    public function __construct(
        public string $executionId,
        public string $correlationId,
        public array $metadata = []
    ) {
        if (trim($this->executionId) === '') {
            throw new InvalidArgumentException('Execution ID cannot be empty.');
        }
        if (trim($this->correlationId) === '') {
            throw new InvalidArgumentException('Correlation ID cannot be empty.');
        }
    }
}
