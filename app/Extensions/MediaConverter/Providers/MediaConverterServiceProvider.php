<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Providers;

use App\Extensions\MediaConverter\Console\PruneMediaConversionsCommand;
use Illuminate\Support\ServiceProvider;

/**
 * Registers MediaConverter extension services, including console commands.
 * Extension migrations are run by Pixely's extension migration runner.
 * API routes are registered centrally by the Extension SDK v2.
 */
final class MediaConverterServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneMediaConversionsCommand::class,
            ]);
        }
    }
}
