<?php

/**
 * Core user management API routes.
 *
 * Registered under api/v1 by UserServiceProvider, following the
 * same per-module routing convention as extensions and Core Auth.
 *
 * Every operation requires authentication AND the matching permission
 * (users.view / users.manage / users.delete). Changing a user's roles
 * additionally requires roles.manage, otherwise users.manage alone would
 * be a privilege-escalation path.
 */

declare(strict_types=1);

use App\Core\Users\Http\Controllers\UserController;
use App\Core\Users\Http\Controllers\ProfileController;
use App\JsonApi\V1\Middleware\EnsureJsonApiMediaType;
use Illuminate\Support\Facades\Route;
use LaravelJsonApi\Laravel\Facades\JsonApiRoute;
use LaravelJsonApi\Laravel\Routing\Relationships;
use LaravelJsonApi\Laravel\Routing\ResourceRegistrar;
use LaravelJsonApi\Laravel\Routing\Route as JsonApiRoutingRoute;

JsonApiRoute::server('v1')
    ->middleware(EnsureJsonApiMediaType::class)
    ->resources(function (ResourceRegistrar $server): void {
        $server->resource('users', UserController::class)
            ->middleware([
                '*' => ['auth:sanctum'],
                'index' => ['permission:users.view'],
                'show' => ['permission:users.view'],
                'store' => ['permission:users.manage'],
                'update' => ['permission:users.manage'],
                'destroy' => ['permission:users.delete'],
            ])
            ->relationships(function (Relationships $relationships): void {
                $relationships->hasMany('roles')->only('show', 'update')->middleware([
                    'show' => ['permission:users.view'],
                    'update' => ['permission:users.manage', 'permission:roles.manage'],
                ]);
            });

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/profile', [ProfileController::class, 'show'])
                ->defaults(JsonApiRoutingRoute::RESOURCE_TYPE, 'users');
            Route::put('/profile', [ProfileController::class, 'update'])
                ->defaults(JsonApiRoutingRoute::RESOURCE_TYPE, 'users');
            Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar'])
                ->defaults(JsonApiRoutingRoute::RESOURCE_TYPE, 'users');
        });
    });
