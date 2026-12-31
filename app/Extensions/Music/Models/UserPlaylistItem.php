<?php

declare(strict_types=1);

namespace App\Extensions\Music\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A video stored in a personal playlist.
 *
 * @property int $id
 * @property int $playlist_id
 * @property string $youtube_video_id
 * @property string $title
 * @property string|null $artist
 * @property string|null $artwork_url
 * @property int|null $duration_ms
 * @property int $position
 */
final class UserPlaylistItem extends Model
{
    protected $table = 'music_user_playlist_items';

    protected $fillable = [
        'playlist_id',
        'youtube_video_id',
        'title',
        'artist',
        'artwork_url',
        'duration_ms',
        'position',
    ];

    protected $casts = [
        'duration_ms' => 'integer',
        'position' => 'integer',
    ];

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(UserPlaylist::class, 'playlist_id');
    }
}
