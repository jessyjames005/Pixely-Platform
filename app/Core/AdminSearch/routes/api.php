<?php

declare(strict_types=1);

use App\Core\AdminSearch\Http\Controllers\AdminSearchController;
use Illuminate\Support\Facades\Route;

// Global search is authenticated and follows the same API surface middleware as other admin APIs.
Route::middleware(['auth:sanctum', 'surface:api'])
    ->get('/admin/search', AdminSearchController::class)
    ->name('api.admin.search');
