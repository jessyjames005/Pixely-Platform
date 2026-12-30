<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

/** Outcome of a download. The destination file only exists on success. */
readonly class IntegrationDownloadResult
{
    private function __construct(
        public bool $successful,
        public int $bytes,
        public ?IntegrationError $error
    ) {
    }

    public static function succeeded(int $bytes): self
    {
        return new self(true, $bytes, null);
    }

    public static function failed(IntegrationError $error): self
    {
        return new self(false, 0, $error);
    }
}
