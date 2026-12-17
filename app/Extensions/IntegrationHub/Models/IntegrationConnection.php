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
    ];

    protected $casts = [
        'config' => 'array',
        'credentials' => 'encrypted:array',
        'is_active' => 'boolean',
    ];
}
