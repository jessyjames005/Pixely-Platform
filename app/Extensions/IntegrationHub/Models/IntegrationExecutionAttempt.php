<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

/**
 * @property string $execution_uuid
 * @property int $id
 * @property string $status
 * @property string|null $lease_token
 * @property Carbon|null $lease_expires_at
 * @property array|null $result
 * @property array|null $error
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $failed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read IntegrationExecution $execution
 */
class IntegrationExecutionAttempt extends Model
{
    /**
     * Composite Primary Key Note:
     * Primary key is composite: (execution_uuid, id).
     * Eloquent does not natively support composite primary keys for instance saves/updates.
     * Use DB query builder or handle persistence explicitly when updating composite identifiers.
     */
    protected $table = 'integration_execution_attempts';

    /** Composite key, which Eloquent only types as a string. */
    // @phpstan-ignore property.defaultValue
    protected $primaryKey = ['execution_uuid', 'id'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'execution_uuid',
        'id',
        'status',
        'lease_token',
        'lease_expires_at',
        'result',
        'error',
        'started_at',
        'completed_at',
        'failed_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'result' => 'array',
        'error' => 'array',
        'lease_expires_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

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
