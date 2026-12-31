<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

/** Protects data encryption keys with a key encryption key kept outside the database. */
interface KeyProvider
{
    public function name(): string;

    /** @return string Opaque wrapped form of the data key. */
    public function wrap(string $dataKey): string;

    public function unwrap(string $wrappedKey): string;

    /** Re-protect a wrapped key with the newest key encryption key version. */
    public function rewrap(string $wrappedKey): string;
}
