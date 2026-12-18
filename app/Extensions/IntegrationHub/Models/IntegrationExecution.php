<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

/**
 * @property string $uuid
 * @property string $connection_uuid
 * @property string $action_name
 * @property string $action_version
 * @property string $status
 * @property array|null $payload
 * @property array|null $result
 * @property array|null $error
 * @property string|null $idempotency_key
 * @property array|null $idempotency_config
 * @property Carbon|null $deadline_at
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $failed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property-read IntegrationConnection $connection
 * @property-read \Illuminate\Database\Eloquent\Collection|IntegrationExecutionAttempt[] $attempts
 * @property-read IntegrationExecutionCurrentAttempt|null $currentAttempt
 * @property-read \Illuminate\Database\Eloquent\Collection|IntegrationOutboxMessage[] $outboxMessages
 * @property-read \Illuminate\Database\Eloquent\Collection|IntegrationIdempotencyKey[] $idempotencyKeys
 */
class IntegrationExecution extends Model
{
    use HasFactory;

    protected $table = 'integration_executions';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'connection_uuid',
        'action_name',
        'action_version',
        'status',
        'payload',
        'result',
        'error',
        'idempotency_key',
        'idempotency_config',
        'deadline_at',
        'started_at',
        'completed_at',
        'failed_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'payload' => 'array',
        'result' => 'array',
        'error' => 'array',
        'idempotency_config' => 'array',
        'deadline_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'failed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_uuid', 'uuid');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(IntegrationExecutionAttempt::class, 'execution_uuid', 'uuid');
    }

    public function currentAttempt(): HasOne
    {
        return $this->hasOne(IntegrationExecutionCurrentAttempt::class, 'execution_uuid', 'uuid');
    }

    public function outboxMessages(): HasMany
    {
        return $this->hasMany(IntegrationOutboxMessage::class, 'execution_uuid', 'uuid');
    }

    public function idempotencyKeys(): HasMany
    {
        return $this->hasMany(IntegrationIdempotencyKey::class, 'execution_uuid', 'uuid');
    }
}
