<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

/** AES-256-GCM with a random nonce and bound associated data. */
final class Aead
{
    private const CIPHER = 'aes-256-gcm';

    private const NONCE_BYTES = 12;

    private const TAG_BYTES = 16;

    /** @return string Base64 of nonce, tag and ciphertext. */
    public static function seal(string $plaintext, string $key, string $context): string
    {
        $nonce = random_bytes(self::NONCE_BYTES);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $nonce, $tag, $context);

        if ($ciphertext === false) {
            throw new VaultException('Encryption failed.');
        }

        return base64_encode($nonce . $tag . $ciphertext);
    }

    public static function open(string $sealed, string $key, string $context): string
    {
        $bytes = base64_decode($sealed, true);

        if ($bytes === false || strlen($bytes) < self::NONCE_BYTES + self::TAG_BYTES) {
            throw new VaultException('Malformed encrypted value.');
        }

        $plaintext = openssl_decrypt(
            substr($bytes, self::NONCE_BYTES + self::TAG_BYTES),
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            substr($bytes, 0, self::NONCE_BYTES),
            substr($bytes, self::NONCE_BYTES, self::TAG_BYTES),
            $context,
        );

        if ($plaintext === false) {
            throw new VaultException('Decryption failed: wrong key or altered data.');
        }

        return $plaintext;
    }
}
