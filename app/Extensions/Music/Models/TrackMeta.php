<?php

declare(strict_types=1);

namespace App\Extensions\Music\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cached display metadata of a YouTube video played on Pixely Music.
 */
final class TrackMeta extends Model
{
    public const YEAR_RELEASE = 'release';

    public const YEAR_UPLOAD = 'upload';

    protected $table = 'music_track_meta';

    protected $fillable = [
        'youtube_video_id',
        'title',
        'artist',
        'duration_ms',
        'release_year',
        'year_source',
        'artwork_url',
        'kind',
        'resolved_at',
    ];

    protected $casts = [
        'duration_ms' => 'integer',
        'release_year' => 'integer',
        'resolved_at' => 'datetime',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'youtube_video_id' => $this->youtube_video_id,
            'title' => $this->title,
            'artist' => $this->artist,
            'duration_ms' => $this->duration_ms,
            'release_year' => $this->release_year,
            'year_source' => $this->year_source,
            'artwork_url' => $this->artwork_url,
            'kind' => $this->kind,
        ];
    }
}
