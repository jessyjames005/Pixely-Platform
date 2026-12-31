<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

readonly class IntegrationAvailability
{
    public function __construct(
        public bool $available,
        public ?string $reason = null,
        public array $metadata = []
    ) {
    }

    public static function available(array $metadata = []): self
    {
        return new self(true, null, $metadata);
    }

    public static function unavailable(string $reason, array $metadata = []): self
    {
        return new self(false, $reason, $metadata);
    }
}
