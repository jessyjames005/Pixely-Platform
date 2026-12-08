<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Registers MediaConverter extension services.
 * Extension migrations are run by Pixely's extension migration runner.
 * API routes are registered centrally by the Extension SDK v2.
 */
final class MediaConverterServiceProvider extends ServiceProvider
{
}
