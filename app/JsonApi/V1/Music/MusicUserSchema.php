<?php

/**
 * JSON:API schema for Music extension users (`music-users`).
 */

declare(strict_types=1);

namespace App\JsonApi\V1\Music;

use App\Extensions\Music\Models\MusicUser;
use LaravelJsonApi\Eloquent\Contracts\Paginator;
use LaravelJsonApi\Eloquent\Fields\Boolean;
use LaravelJsonApi\Eloquent\Fields\ID;
use LaravelJsonApi\Eloquent\Fields\Relations\BelongsTo;
use LaravelJsonApi\Eloquent\Fields\Str;
use LaravelJsonApi\Eloquent\Filters\Where;
use LaravelJsonApi\Eloquent\Pagination\PagePagination;
use LaravelJsonApi\Eloquent\Schema;

final class MusicUserSchema extends Schema
{
    public static string $model = MusicUser::class;

    protected static string $resourceType = 'music-users';

    public static function type(): string
    {
        return static::$resourceType;
    }

    public function fields(): array
    {
        return [
            ID::make(),
            Str::make('name')->sortable(),
            Str::make('email')->sortable(),
            Str::make('role')->sortable(),
            Str::make('status')->sortable(),
            Str::make('oauthProvider'),
            Str::make('oauthId'),
            Boolean::make('twoFactorEnabled'),
            BelongsTo::make('user')->type('users'),
        ];
    }

    public function filters(): array
    {
        return [
            Where::make('role'),
            Where::make('status'),
            Where::make('name')->using('like'),
        ];
    }

    public function pagination(): Paginator
    {
        return PagePagination::make()->withDefaultPerPage(20);
    }
}
