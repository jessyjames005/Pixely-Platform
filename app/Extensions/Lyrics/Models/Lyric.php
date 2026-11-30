<?php

/**
 * Lyric model representing aggregated song lyrics.
 */

declare(strict_types=1);

namespace App\Extensions\Lyrics\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $artist
 * @property string $title
 * @property string $source
 * @property bool $has_timestamps
 * @property string $sync_level
 * @property string $lyrics
 * @property ?array<int, array<string, mixed>> $timed_lyrics
 * @property string $language
 */
final class Lyric extends Model
{
    protected $table = 'lyrics_items';

    protected $fillable = [
        'artist',
        'title',
        'source',
        'has_timestamps',
        'sync_level',
        'lyrics',
        'timed_lyrics',
        'language',
    ];

    protected $casts = [
        'has_timestamps' => 'boolean',
        'timed_lyrics' => 'array',
    ];
}
