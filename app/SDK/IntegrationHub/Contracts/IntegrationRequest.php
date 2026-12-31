<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

use InvalidArgumentException;

readonly class IntegrationRequest
{
    public function __construct(
        public string $correlationId,
        public ConnectionReference $connection,
        public IntegrationAction $action,
        public array $payload = [],
        public ?string $idempotencyKey = null,
        public array $metadata = []
    ) {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $this->correlationId)) {
            throw new InvalidArgumentException('Correlation ID must be a valid UUID v4.');
        }
        if ($this->idempotencyKey !== null && trim($this->idempotencyKey) === '') {
            throw new InvalidArgumentException('Idempotency key cannot be empty when provided.');
        }
    }
}
