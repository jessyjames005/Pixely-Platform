<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

use InvalidArgumentException;

readonly class IntegrationDispatchResult implements IntegrationResultInterface
{
    public function __construct(
        private bool $accepted,
        private ?ExecutionReference $executionReference,
        private ?IntegrationError $error,
        private array $metadata = []
    ) {
        if ($this->accepted) {
            if ($this->executionReference === null) {
                throw new InvalidArgumentException('Accepted dispatch result requires an execution reference.');
            }
            if ($this->error !== null) {
                throw new InvalidArgumentException('Accepted dispatch result cannot have an error.');
            }
        } else {
            if ($this->error === null) {
                throw new InvalidArgumentException('Refused dispatch result requires an error.');
            }
            if ($this->executionReference !== null) {
                throw new InvalidArgumentException('Refused dispatch result cannot have an execution reference.');
            }
        }
    }

    public static function accepted(ExecutionReference $executionReference, array $metadata = []): self
    {
        return new self(true, $executionReference, null, $metadata);
    }

    public static function refused(IntegrationError $error, array $metadata = []): self
    {
        return new self(false, null, $error, $metadata);
    }

    public function isAccepted(): bool
    {
        return $this->accepted;
    }

    public function getExecutionReference(): ?ExecutionReference
    {
        return $this->executionReference;
    }

    public function getError(): ?IntegrationError
    {
        return $this->error;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }
}
