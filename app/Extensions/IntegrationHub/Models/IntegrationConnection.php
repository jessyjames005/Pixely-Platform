<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Extensions\IntegrationHub\Vault\CredentialAudit;
use App\Extensions\IntegrationHub\Vault\VaultCredentials;
use Carbon\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string|null $description
 * @property string $connector_type
 * @property string $base_url
 * @property array|null $config
 * @property array|null $credentials
 * @property bool $is_active
 * @property string|null $consumer_key
 * @property bool $allow_private_network
 * @property Carbon|null $credentials_rotated_at
 * @property Carbon|null $credentials_revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class IntegrationConnection extends Model
{
    use HasFactory;

    protected $table = 'integration_connections';

    protected $fillable = [
        'uuid',
        'name',
        'description',
        'connector_type',
        'base_url',
        'config',
        'credentials',
        'is_active',
        'consumer_key',
        'allow_private_network',
    ];

    protected $casts = [
        'config' => 'array',
        'credentials' => VaultCredentials::class,
        'credentials_rotated_at' => 'datetime',
        'credentials_revoked_at' => 'datetime',
        'is_active' => 'boolean',
        'allow_private_network' => 'boolean',
    ];

    /** The vault authenticates the UUID, so it must be set before the credentials. */
    public function fill(array $attributes): static
    {
        if (array_key_exists('credentials', $attributes)) {
            $credentials = $attributes['credentials'];
            unset($attributes['credentials']);
            $attributes['credentials'] = $credentials;
        }

        return parent::fill($attributes);
    }

    /**
     * @return array<string, mixed>|null
     *
     * @throws \Throwable When the vault or the key provider cannot open the value.
     */
    public function decryptCredentials(): ?array
    {
        return $this->credentials;
    }

    public function hasCredentials(): bool
    {
        return ($this->attributes['credentials'] ?? null) !== null;
    }

    /** Every change of the stored secret leaves a trace, whatever the code path. */
    protected static function booted(): void
    {
        static::created(function (self $connection): void {
            if ($connection->hasCredentials()) {
                CredentialAudit::record($connection->uuid, 'created');
            }
        });
        static::updated(function (self $connection): void {
            if ($connection->wasChanged('credentials')) {
                CredentialAudit::record($connection->uuid, $connection->hasCredentials() ? 'rotated' : 'revoked');
            }
        });
        static::deleted(function (self $connection): void {
            if ($connection->hasCredentials()) {
                CredentialAudit::record($connection->uuid, 'deleted');
            }
        });
    }

    public function executions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IntegrationExecution::class, 'connection_uuid', 'uuid');
    }

    public function idempotencyKeys(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IntegrationIdempotencyKey::class, 'connection_uuid', 'uuid');
    }
}
