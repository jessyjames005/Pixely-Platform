<?php

declare(strict_types=1);

use App\Extensions\Lyrics\Http\Controllers\Api\LyricsController;
use App\JsonApi\V1\Middleware\EnsureJsonApiMediaType;
use Illuminate\Support\Facades\Route;

/**
 * Lyrics extension API routes (Lyrica compatible).
 */
Route::middleware([
    EnsureJsonApiMediaType::class,
    'auth:sanctum',
    'permission:lyrics.view',
])->group(function () {
    Route::get('/lyrics', [LyricsController::class, 'index']);
    Route::get('/suggestion', [LyricsController::class, 'suggestion']);
});
