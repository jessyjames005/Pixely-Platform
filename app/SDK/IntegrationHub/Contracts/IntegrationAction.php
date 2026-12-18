<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

use InvalidArgumentException;

readonly class IntegrationAction
{
    public function __construct(
        public string $actionName,
        public string $version = '1.0',
        public array $parameters = []
    ) {
        if (trim($this->actionName) === '') {
            throw new InvalidArgumentException('Action name cannot be empty.');
        }
        if (trim($this->version) === '') {
            throw new InvalidArgumentException('Action version cannot be empty.');
        }
    }

    public function qualifiedName(): string
    {
        return "{$this->actionName}@{$this->version}";
    }
}
