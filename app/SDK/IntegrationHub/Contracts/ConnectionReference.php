<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

use InvalidArgumentException;

readonly class ConnectionReference
{
    public function __construct(
        public string $connectionId,
        public string $provider,
        public array $metadata = []
    ) {
        if (trim($this->connectionId) === '') {
            throw new InvalidArgumentException('Connection ID cannot be empty.');
        }
        if (trim($this->provider) === '') {
            throw new InvalidArgumentException('Provider cannot be empty.');
        }
    }
}
