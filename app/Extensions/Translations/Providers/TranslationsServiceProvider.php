<?php

declare(strict_types=1);

namespace App\Extensions\Translations\Providers;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Extensions\Translations\Services\TranslationsAdminSearchProvider;
use Illuminate\Support\ServiceProvider;

final class TranslationsServiceProvider extends ServiceProvider
{
    /**
     * Tag extension translation search only while Translations is enabled.
     */
    public function register(): void
    {
        $this->app->tag(TranslationsAdminSearchProvider::class, AdminSearchProviderInterface::class);
    }

    public function boot(): void
    {
    }
}
