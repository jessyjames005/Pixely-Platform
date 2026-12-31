<?php

declare(strict_types=1);

namespace App\Extensions\Music\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Extensions\Music\Console\BackfillFavoriteMetaCommand;
use App\Extensions\Music\Services\MusicAdminSearchProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Registers Music extension services.
 * Extension migrations are run by Pixely's extension migration runner.
 * API routes are registered centrally by the Extension SDK v2.
 */
final class MusicServiceProvider extends ServiceProvider
{
    /**
     * Tag Music search only when its enabled extension provider boots.
     */
    public function register(): void
    {
        $this->app->tag(MusicAdminSearchProvider::class, AdminSearchProviderInterface::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                BackfillFavoriteMetaCommand::class,
            ]);
        }
    }
}
