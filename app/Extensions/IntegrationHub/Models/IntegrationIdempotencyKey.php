<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

/**
 * @property string $connection_uuid
 * @property string $key
 * @property string|null $execution_uuid
 * @property string $payload_hash
 * @property string $status
 * @property array|null $response_snapshot
 * @property Carbon $expires_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read IntegrationConnection $connection
 * @property-read IntegrationExecution|null $execution
 */
class IntegrationIdempotencyKey extends Model
{
    /**
     * Composite Primary Key Note:
     * Primary key is composite: (connection_uuid, key).
     * Eloquent does not natively support composite primary keys for instance saves/updates.
     * Use DB query builder or handle persistence explicitly when updating composite identifiers.
     */
    protected $table = 'integration_idempotency_keys';

    /** Composite key, which Eloquent only types as a string. */
    // @phpstan-ignore property.defaultValue
    protected $primaryKey = ['connection_uuid', 'key'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'connection_uuid',
        'key',
        'execution_uuid',
        'payload_hash',
        'status',
        'response_snapshot',
        'expires_at',
        'completed_at',
    ];

    protected $casts = [
        'response_snapshot' => 'array',
        'expires_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_uuid', 'uuid');
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(IntegrationExecution::class, 'execution_uuid', 'uuid');
    }

    /**
     * Set the keys for a save update query to support composite keys.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    protected function setKeysForSaveQuery($query)
    {
        $keys = $this->getKeyName();
        // @phpstan-ignore function.impossibleType
        if (is_array($keys)) {
            foreach ($keys as $keyName) {
                $query->where($keyName, '=', $this->original[$keyName] ?? $this->getAttribute($keyName));
            }
            return $query;
        }

        // @phpstan-ignore return.type
        return parent::setKeysForSaveQuery($query);
    }
}
