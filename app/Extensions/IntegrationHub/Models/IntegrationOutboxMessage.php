<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

/**
 * @property string $uuid
 * @property string|null $execution_uuid
 * @property string $status
 * @property Carbon $available_at
 * @property string|null $relay_token
 * @property Carbon|null $relay_expires_at
 * @property int $attempt_count
 * @property array|null $payload
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property-read IntegrationExecution|null $execution
 */
class IntegrationOutboxMessage extends Model
{
    use HasFactory;

    protected $table = 'integration_outbox_messages';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'execution_uuid',
        'status',
        'available_at',
        'relay_token',
        'relay_expires_at',
        'attempt_count',
        'payload',
        'published_at',
    ];

    protected $casts = [
        'attempt_count' => 'integer',
        'payload' => 'array',
        'available_at' => 'datetime',
        'relay_expires_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function execution(): BelongsTo
    {
        return $this->belongsTo(IntegrationExecution::class, 'execution_uuid', 'uuid');
    }
}
