<?php

declare(strict_types=1);

namespace App\Extensions\Music\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A personal playlist owned by a signed-in Pixely Music listener.
 */
final class UserPlaylist extends Model
{
    public const MAX_PER_USER = 50;

    public const MAX_ITEMS = 500;

    protected $table = 'music_user_playlists';

    protected $fillable = ['user_id', 'name'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(UserPlaylistItem::class, 'playlist_id')->orderBy('position')->orderBy('id');
    }
}
