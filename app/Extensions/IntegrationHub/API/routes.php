<?php

declare(strict_types=1);

use App\Extensions\IntegrationHub\Http\Controllers\Api\IntegrationConnectionController;
use Illuminate\Support\Facades\Route;

Route::prefix('integration-hub')->middleware(['web', 'auth'])->group(function () {
    Route::get('connections', [IntegrationConnectionController::class, 'index']);
    Route::post('connections', [IntegrationConnectionController::class, 'store']);
    Route::get('connections/{uuid}', [IntegrationConnectionController::class, 'show']);
    Route::put('connections/{uuid}', [IntegrationConnectionController::class, 'update']);
    Route::delete('connections/{uuid}', [IntegrationConnectionController::class, 'destroy']);
    Route::post('connections/{uuid}/test', [IntegrationConnectionController::class, 'test']);
});
