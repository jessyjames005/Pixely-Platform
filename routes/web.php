<?php

/**
 * Public web routes.
 */

declare(strict_types=1);

use Dedoc\Scramble\Scramble;
use Illuminate\Support\Facades\Route;
use App\Core\Websites\Http\Controllers\PublicPageController;
use App\Core\Websites\Http\Controllers\WebsiteSitemapController;

Route::middleware('surface:public')->get('/sitemap.xml', [WebsiteSitemapController::class, 'sitemap']);
Route::middleware('surface:public')->get('/robots.txt', [WebsiteSitemapController::class, 'robots']);

Route::middleware('surface:public')->get('/', function () {
    return view('app');
})->name('public.home');

/**
 * Pixely Movies public single-page application.
 *
 * Serves the Vue application for the CinemaMovie public experience
 * (home, movie detail, people) under /pixely-movies so direct loads
 * and deep links resolve without depending on a published page record.
 */
Route::middleware('surface:public')->get('/pixely-movies/{any?}', function () {
    return view('app');
})->where('any', '.*')->name('pixely-movies.application');

/**
 * Pixely Music public single-page application.
 *
 * Serves the Vue application for the Music public experience
 * under /pixely-music so direct loads and deep links resolve.
 */
Route::middleware('surface:public')->get('/pixely-music/{any?}', function () {
    return view('app');
})->where('any', '.*')->name('pixely-music.application');

/**
 * Pixely Converter public single-page application.
 *
 * Serves the Vue application for the Media Converter public experience
 * under /pixely-converter so direct loads and deep links resolve.
 */
Route::middleware('surface:public')->get('/pixely-converter/{any?}', function () {
    return view('app');
})->where('any', '.*')->name('pixely-converter.application');

/**
 * Swagger UI documentation.
 *
 * The Swagger UI interface consumes the generated OpenAPI specification.
 */
Route::view('/docs/api', 'api.swagger')
    ->name('api.documentation');

/**
 * Generated OpenAPI specification.
 *
 * The specification is generated from the platform API definitions
 * and exposed read-only for Swagger UI.
 */
Scramble::registerJsonSpecificationRoute('docs/api/openapi.json')
    ->name('api.openapi');

/**
 * Vue administration application.
 *
 * Laravel serves the Vue application entry point.
 * Vue Router handles the administration routes afterwards.
 */
Route::view('/admin/{any?}', 'app')
    ->middleware(['auth', 'surface:admin', 'permission:system.admin.access'])
    ->where('any', '.*')
    ->name('admin.application');

/**
 * Vue administration login page.
 *
 * Served outside /admin so it stays accessible when the
 * administration routes require authentication.
 */
Route::view('/login', 'app')
    ->name('login.application');

/**
 * Password recovery screens.
 *
 * Public Vue screens, like /login. The reset link emailed to a user
 * points at /reset-password (see AuthServiceProvider).
 */
Route::view('/forgot-password', 'app')
    ->name('forgot-password.application');
Route::view('/reset-password', 'app')
    ->name('reset-password.application');

/**
 * User Space application.
 *
 * Serves the Vue application for authenticated users.
 * Step 3 of the progressive migration plan.
 */
Route::view('/account/{any?}', 'app')
    ->middleware(['auth', 'surface:user'])
    ->where('any', '.*')
    ->name('user.application');

/**
 * Public Vue application fallback.
 *
 * Registered as the router fallback so it is matched last and never
 * shadows a real route. Only published website pages are served;
 * reserved platform paths and unknown pages get a real 404.
 */
Route::fallback(PublicPageController::class)
    ->middleware('surface:public')
    ->where('fallbackPlaceholder', '(?!(?:admin|account|api|docs|login|forgot-password|reset-password|sanctum|up|pixely-converter|pixely-music|pixely-movies)(?:/|$)).*');
