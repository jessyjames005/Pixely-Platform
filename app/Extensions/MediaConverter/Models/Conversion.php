<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents one short-lived conversion request and its private artifacts.
 *
 * @property int $id
 * @property string $uuid
 * @property string $status
 * @property string|null $source_url
 * @property string|null $source_disk
 * @property string|null $source_path
 * @property string|null $source_mime
 * @property string $format
 * @property string|null $batch_id
 * @property string $quality
 * @property string|null $title
 * @property string|null $artist
 * @property string|null $thumbnail_url
 * @property string|null $download_name
 * @property string|null $output_disk
 * @property string|null $output_path
 * @property string|null $error_code
 * @property \Illuminate\Support\Carbon|null $rights_confirmed_at
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
final class Conversion extends Model
{
    protected $table = 'media_conversions';

    protected $fillable = [
        'uuid',
        'user_id',
        'status',
        'source_url',
        'source_disk',
        'source_path',
        'source_mime',
        'format',
        'batch_id',
        'quality',
        'title',
        'artist',
        'thumbnail_url',
        'download_name',
        'output_disk',
        'output_path',
        'error_code',
        'rights_confirmed_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            // Direct source URLs may contain temporary access tokens.
            'source_url' => 'encrypted',
            'rights_confirmed_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
