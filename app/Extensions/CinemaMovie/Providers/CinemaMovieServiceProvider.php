<?php

declare(strict_types=1);

namespace App\Extensions\CinemaMovie\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Extensions\CinemaMovie\Services\CinemaMovieAdminSearchProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Registers CinemaMovie translation resources.
 */
final class CinemaMovieServiceProvider extends ServiceProvider
{
    /**
     * Tag CinemaMovie search only when its enabled extension provider boots.
     */
    public function register(): void
    {
        $this->app->tag(CinemaMovieAdminSearchProvider::class, AdminSearchProviderInterface::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'cinema-movie');
    }
}
