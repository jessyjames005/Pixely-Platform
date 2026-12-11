<?php

/**
 * Public media conversion API routes.
 *
 * Core registers these routes under api/v1 only while the extension is active.
 */

declare(strict_types=1);

use App\Extensions\MediaConverter\Http\Controllers\PublicConversionController;
use Illuminate\Support\Facades\Route;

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

Route::get('/public/media-converter/status', [PublicConversionController::class, 'systemStatus']);

Route::prefix('public/media-converter/conversions')
    ->middleware('throttle:60,1')
    ->group(function (): void {
        Route::get('/{uuid}', [PublicConversionController::class, 'status'])->whereUuid('uuid');
        Route::get('/{uuid}/download', [PublicConversionController::class, 'download'])->whereUuid('uuid');
    });
