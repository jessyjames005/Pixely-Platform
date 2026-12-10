<?php

/**
 * CinemaUser model representing extension-scoped users and members.
 */

declare(strict_types=1);

namespace App\Extensions\CinemaMovie\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 */
final class CinemaUser extends Model
{
    protected $table = 'cinema_users';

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
