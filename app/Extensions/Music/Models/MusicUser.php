<?php

/**
 * MusicUser model representing extension-scoped users and contributors.
 */

declare(strict_types=1);

namespace App\Extensions\Music\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string $email
 */
final class MusicUser extends Model
{
    protected $table = 'music_users';

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'password',
        'role',
        'status',
        'oauth_provider',
        'oauth_id',
        'two_factor_enabled',
        'two_factor_secret',
    ];

    protected $hidden = [
        'password',
        'two_factor_secret',
    ];

    protected $casts = [
        'two_factor_enabled' => 'boolean',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
