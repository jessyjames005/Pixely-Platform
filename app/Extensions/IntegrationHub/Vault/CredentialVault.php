<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

use JsonException;

/**
 * Envelope encryption: each stored value has its own data key, wrapped by the
 * key provider. The connection UUID is authenticated, so a value copied to
 * another connection cannot be decrypted.
 */
final class CredentialVault
{
    /** How long an unwrapped data key stays in memory, to spare the key provider. */
    private const CACHE_SECONDS = 60;

    /** @var array<string, array{0: string, 1: int}> */
    private array $dataKeys = [];

    public function __construct(private readonly KeyProvider $provider)
    {
    }

    /** @param array<string, mixed> $credentials */
    public function seal(array $credentials, string $connectionUuid): string
    {
        $dataKey = random_bytes(32);

        return json_encode([
            'v' => 1,
            'provider' => $this->provider->name(),
            'key' => $this->provider->wrap($dataKey),
            'data' => Aead::seal(json_encode($credentials, JSON_THROW_ON_ERROR), $dataKey, $connectionUuid),
        ], JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    public function open(string $stored, string $connectionUuid): array
    {
        $envelope = $this->envelope($stored);
        $plaintext = Aead::open($envelope['data'], $this->dataKey($envelope['key']), $connectionUuid);

        try {
            return json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new VaultException('Malformed credentials.');
        }
    }

    /** Re-wrap the data key with the newest key version; the data is unchanged. */
    public function rewrap(string $stored): string
    {
        $envelope = $this->envelope($stored);
        $envelope['key'] = $this->provider->rewrap($envelope['key']);

        return json_encode($envelope, JSON_THROW_ON_ERROR);
    }

    public static function isEnvelope(string $stored): bool
    {
        $decoded = json_decode($stored, true);

        return is_array($decoded) && isset($decoded['v'], $decoded['provider'], $decoded['key'], $decoded['data']);
    }

    /** @return array{v: int, provider: string, key: string, data: string} */
    private function envelope(string $stored): array
    {
        if (! self::isEnvelope($stored)) {
            throw new VaultException('Not a vault envelope.');
        }

        $envelope = json_decode($stored, true);

        if ($envelope['provider'] !== $this->provider->name()) {
            throw new VaultException('The value was sealed by another key provider.');
        }

        return $envelope;
    }

    private function dataKey(string $wrapped): string
    {
        [$key, $expires] = $this->dataKeys[$wrapped] ?? [null, 0];

        if ($key === null || $expires < time()) {
            $key = $this->provider->unwrap($wrapped);
            $this->dataKeys[$wrapped] = [$key, time() + self::CACHE_SECONDS];
        }

        return $key;
    }
}
