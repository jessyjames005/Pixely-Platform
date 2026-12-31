<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * OpenBao / HashiCorp Vault Transit engine: the key encryption key never leaves
 * the server. The address comes from operator configuration, not from users, so
 * it may be private. TLS is mandatory unless the server is on this machine.
 */
final class TransitKeyProvider implements KeyProvider
{
    /**
     * @param array{address?: ?string, token?: ?string, token_file?: ?string,
     *     mount?: string, key?: string, ca_bundle?: ?string} $config
     */
    public function __construct(private readonly array $config)
    {
        $address = (string) ($config['address'] ?? '');
        $scheme = parse_url($address, PHP_URL_SCHEME);
        $isLocal = in_array(parse_url($address, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true);

        if ($scheme !== 'https' && ! ($scheme === 'http' && $isLocal)) {
            throw new VaultException('The Transit address must use HTTPS unless it is local.');
        }
    }

    public function name(): string
    {
        return 'transit';
    }

    public function wrap(string $dataKey): string
    {
        return $this->call('encrypt', ['plaintext' => base64_encode($dataKey)], 'ciphertext');
    }

    public function unwrap(string $wrappedKey): string
    {
        $key = base64_decode($this->call('decrypt', ['ciphertext' => $wrappedKey], 'plaintext'), true);

        if ($key === false) {
            throw new VaultException('Transit returned an unreadable key.');
        }

        return $key;
    }

    public function rewrap(string $wrappedKey): string
    {
        return $this->call('rewrap', ['ciphertext' => $wrappedKey], 'ciphertext');
    }

    /** @param array<string, string> $body */
    private function call(string $operation, array $body, string $field): string
    {
        $url = sprintf(
            '%s/v1/%s/%s/%s',
            rtrim((string) $this->config['address'], '/'),
            trim($this->config['mount'] ?? 'transit', '/'),
            $operation,
            rawurlencode($this->config['key'] ?? 'integration-hub'),
        );

        try {
            $request = Http::timeout(5)
                ->connectTimeout(3)
                ->withHeaders(['X-Vault-Token' => $this->token()])
                ->withOptions(['allow_redirects' => false]);

            if (! empty($this->config['ca_bundle'])) {
                $request = $request->withOptions(['verify' => $this->config['ca_bundle']]);
            }

            $response = $request->post($url, $body);
        } catch (VaultException $e) {
            throw $e;
        } catch (Throwable) {
            throw new VaultException('The secrets manager is unreachable.');
        }

        $value = $response->successful() ? $response->json("data.{$field}") : null;

        if (! is_string($value) || $value === '') {
            throw new VaultException("The secrets manager refused the {$operation} operation (HTTP {$response->status()}).");
        }

        return $value;
    }

    private function token(): string
    {
        $file = $this->config['token_file'] ?? null;
        $token = $file && is_readable($file) ? trim((string) file_get_contents($file)) : (string) ($this->config['token'] ?? '');

        if ($token === '') {
            throw new VaultException('No token is configured for the secrets manager.');
        }

        return $token;
    }
}
