<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

/** Key encryption key read from the environment. Meant for development and CI. */
final class LocalKeyProvider implements KeyProvider
{
    private const CONTEXT = 'integration-hub:data-key';

    private readonly string $key;

    public function __construct(?string $encodedKey)
    {
        $key = base64_decode((string) $encodedKey, true);

        if ($key === false || strlen($key) !== 32) {
            throw new VaultException('INTEGRATION_HUB_KEK must be 32 bytes, base64 encoded.');
        }

        $this->key = $key;
    }

    public function name(): string
    {
        return 'local';
    }

    public function wrap(string $dataKey): string
    {
        return Aead::seal($dataKey, $this->key, self::CONTEXT);
    }

    public function unwrap(string $wrappedKey): string
    {
        return Aead::open($wrappedKey, $this->key, self::CONTEXT);
    }

    public function rewrap(string $wrappedKey): string
    {
        return $this->wrap($this->unwrap($wrappedKey));
    }
}
