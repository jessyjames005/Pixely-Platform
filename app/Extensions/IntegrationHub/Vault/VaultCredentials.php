<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Eloquent cast of the connection credentials. Values written before the vault
 * (Laravel encrypted JSON) stay readable until they are migrated.
 *
 * @implements CastsAttributes<array<string, mixed>, array<string, mixed>>
 */
final class VaultCredentials implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (CredentialVault::isEnvelope($value)) {
            return VaultFactory::shared()->open($value, (string) ($attributes['uuid'] ?? ''));
        }

        return json_decode(Crypt::decryptString($value), true);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (empty($attributes['uuid'])) {
            throw new VaultException('A connection needs its UUID before credentials.');
        }

        return VaultFactory::shared()->seal($value, (string) $attributes['uuid']);
    }
}
