<?php

declare(strict_types=1);

namespace App\Extensions\Files\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Extensions\Files\Services\FilesAdminSearchProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Registers Files extension services, routes and migrations.
 *
 * FileUploadService/FileUploadValidator remain the shared entry point
 * other extensions use for validated upload/thumbnail handling — the
 * routes registered here are for the extension's OWN standalone API
 * (list/upload/delete against the central `files` table), independent
 * of that.
 */
final class FilesServiceProvider extends ServiceProvider
{
    /**
     * Tag the extension-owned search provider when the enabled extension boots.
     */
    public function register(): void
    {
        $this->app->tag(FilesAdminSearchProvider::class, AdminSearchProviderInterface::class);
    }

    public function boot(): void
    {

        $this->loadMigrationsFrom(
            __DIR__ . '/../Database/Migrations'
        );
    }
}
