<?php

/**
 * JSON:API schema for CinemaMovie extension users (`cinema-users`).
 */

declare(strict_types=1);

namespace App\JsonApi\V1\CinemaMovie;

use App\Extensions\CinemaMovie\Models\CinemaUser;
use LaravelJsonApi\Eloquent\Contracts\Paginator;
use LaravelJsonApi\Eloquent\Fields\Boolean;
use LaravelJsonApi\Eloquent\Fields\ID;
use LaravelJsonApi\Eloquent\Fields\Relations\BelongsTo;
use LaravelJsonApi\Eloquent\Fields\Str;
use LaravelJsonApi\Eloquent\Filters\Where;
use LaravelJsonApi\Eloquent\Pagination\PagePagination;
use LaravelJsonApi\Eloquent\Schema;

final class CinemaUserSchema extends Schema
{
    public static string $model = CinemaUser::class;

    protected static string $resourceType = 'cinema-users';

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
