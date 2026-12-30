<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class IntegrationConnection extends Model
{
    use HasFactory;

    /**
     * Storage limitations note:
     * Credentials are currently stored using Laravel's native 'encrypted:array' Eloquent cast
     * (AES-256-CBC via APP_KEY). This is an explicit temporary mechanism for IH2.
     * Future iterations will integrate a dedicated Credential Vault with granular RBAC,
     * audit logging, and automated secret rotation. Secrets are never exposed in API responses.
     */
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
        'credentials' => 'encrypted:array',
        'is_active' => 'boolean',
        'allow_private_network' => 'boolean',
    ];

    public function executions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IntegrationExecution::class, 'connection_uuid', 'uuid');
    }

    public function idempotencyKeys(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IntegrationIdempotencyKey::class, 'connection_uuid', 'uuid');
    }
}
