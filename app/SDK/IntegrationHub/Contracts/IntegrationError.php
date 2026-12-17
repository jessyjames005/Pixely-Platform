<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

use InvalidArgumentException;

readonly class IntegrationError
{
    public function __construct(
        public string $code,
        public string $message,
        public array $details = []
    ) {
        if (trim($this->code) === '') {
            throw new InvalidArgumentException('Error code cannot be empty.');
        }
        if (trim($this->message) === '') {
            throw new InvalidArgumentException('Error message cannot be empty.');
        }
    }

    /**
     * @return array{code: string, message: string, details: array}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'message' => $this->message,
            'details' => $this->details,
        ];
    }
}
