<?php

/**
 * Media conversion API routes.
 *
 * Core registers these routes under api/v1 only while the extension is active.
 *
 * The public site stays reachable by everybody, but converting is an action
 * bound to an account: creating, searching, following and downloading
 * conversions all require a signed-in user. Only the availability probe stays
 * open, so guests can still see whether the converter is ready.
 */

declare(strict_types=1);

use App\Extensions\MediaConverter\Http\Controllers\PublicConversionController;
use App\Extensions\MediaConverter\Http\Controllers\UserConversionController;
use Illuminate\Support\Facades\Route;

Route::get('/public/media-converter/status', [PublicConversionController::class, 'systemStatus']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/public/media-converter/conversions', [PublicConversionController::class, 'create'])
        ->middleware('throttle:10,1');

    Route::prefix('public/media-converter/batches')
        ->middleware('throttle:60,1')
        ->group(function (): void {
            Route::get('/{uuid}', [PublicConversionController::class, 'batchStatus'])->whereUuid('uuid');
            Route::get('/{uuid}/download', [PublicConversionController::class, 'batchDownload'])->whereUuid('uuid');
        });

    Route::get('/public/media-converter/search', [PublicConversionController::class, 'search'])
        ->middleware('throttle:10,1');

    Route::prefix('public/media-converter/conversions')
        ->middleware('throttle:60,1')
        ->group(function (): void {
            Route::get('/{uuid}', [PublicConversionController::class, 'status'])->whereUuid('uuid');
            Route::get('/{uuid}/download', [PublicConversionController::class, 'download'])->whereUuid('uuid');
        });
});

// The signed-in user's own recent conversions (shown in their account).
Route::get('/me/media-converter/conversions', [UserConversionController::class, 'index'])
    ->middleware(['auth:sanctum', 'surface:user', 'throttle:60,1']);
