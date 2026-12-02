<?php

/**
 * Lyrics service provider.
 */

declare(strict_types=1);

namespace App\Extensions\Lyrics\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Extensions\Lyrics\Services\LyricsAdminSearchProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Registers Lyrics extension services.
 */
final class LyricsServiceProvider extends ServiceProvider
{
    /**
     * Tag Lyrics search only when its enabled extension provider boots.
     */
    public function register(): void
    {
        $this->app->tag(LyricsAdminSearchProvider::class, AdminSearchProviderInterface::class);
    }
}
