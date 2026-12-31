<?php

declare(strict_types=1);

use App\Extensions\IntegrationHub\Http\Controllers\Api\IntegrationConnectionController;
use Illuminate\Support\Facades\Route;

Route::prefix('integration-hub')->middleware(['web', 'auth'])->group(function () {
    Route::get('connections', [IntegrationConnectionController::class, 'index'])
        ->middleware('permission:integration-hub.connections.view');
    Route::post('connections', [IntegrationConnectionController::class, 'store'])
        ->middleware('permission:integration-hub.connections.manage');
    Route::get('connections/{uuid}', [IntegrationConnectionController::class, 'show'])
        ->middleware('permission:integration-hub.connections.view');
    Route::put('connections/{uuid}', [IntegrationConnectionController::class, 'update'])
        ->middleware('permission:integration-hub.connections.manage');
    Route::delete('connections/{uuid}', [IntegrationConnectionController::class, 'destroy'])
        ->middleware('permission:integration-hub.connections.delete');
    Route::post('connections/{uuid}/test', [IntegrationConnectionController::class, 'test'])
        ->middleware('permission:integration-hub.connections.manage');
    Route::delete('connections/{uuid}/credentials', [IntegrationConnectionController::class, 'revokeCredentials'])
        ->middleware('permission:integration-hub.connections.manage');
    Route::get('connections/{uuid}/credentials/audit', [IntegrationConnectionController::class, 'credentialAudit'])
        ->middleware('permission:integration-hub.connections.manage');
});
