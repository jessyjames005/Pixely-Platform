<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

/**
 * @property string $execution_uuid
 * @property int $attempt_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property-read IntegrationExecution $execution
 * @property-read IntegrationExecutionAttempt|null $attempt
 */
class IntegrationExecutionCurrentAttempt extends Model
{
    protected $table = 'integration_execution_current_attempts';

    protected $primaryKey = 'execution_uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'execution_uuid',
        'attempt_id',
    ];

    protected $casts = [
        'attempt_id' => 'integer',
    ];

    public function execution(): BelongsTo
    {
        return $this->belongsTo(IntegrationExecution::class, 'execution_uuid', 'uuid');
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(IntegrationExecutionAttempt::class, 'execution_uuid', 'execution_uuid')
            ->where('id', $this->attempt_id);
    }
}
