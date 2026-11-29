<?php

declare(strict_types=1);

use App\Extensions\Lyrics\Http\Controllers\Api\LyricsController;
use App\JsonApi\V1\Middleware\EnsureJsonApiMediaType;
use Illuminate\Support\Facades\Route;

/**
 * Lyrics extension API routes (Lyrica compatible).
 */

// Public read-only endpoints (no auth required for public music players)
Route::prefix('public/lyrics')->middleware('throttle:120,1')->group(function (): void {
    Route::get('/', [LyricsController::class, 'index']);
    Route::get('/suggestion', [LyricsController::class, 'suggestion']);
    Route::get('/available', [LyricsController::class, 'available']);
});

// Admin / Authenticated endpoints
Route::middleware([
    EnsureJsonApiMediaType::class,
    'auth:sanctum',
    'permission:lyrics.view',
])->group(function () {
    Route::get('/lyrics', [LyricsController::class, 'index']);
    Route::get('/suggestion', [LyricsController::class, 'suggestion']);
    Route::get('/available', [LyricsController::class, 'available']);
});
