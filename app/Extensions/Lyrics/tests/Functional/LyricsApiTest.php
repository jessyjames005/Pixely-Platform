<?php

/**
 * Functional tests for Lyrics API endpoints (public availability and fetching).
 */

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Core\Extensions\Permissions\ExtensionPermissionSynchronizer;
use App\Extensions\Lyrics\LyricsExtension;
use App\Extensions\Lyrics\Providers\LyricsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->register(LyricsServiceProvider::class);

    if (! Schema::hasTable('lyrics_items')) {
        app(ExtensionMigrationRunner::class)->migrate('lyrics');
    }

    $extension = new LyricsExtension();
    app(ExtensionPermissionSynchronizer::class)->sync($extension);
});

it('returns availability and lyrics successfully via public api', function (): void {
    /** @var TestCase $testCase */
    $testCase = $this;

    $testCase->getJson('/api/v1/public/lyrics/available?artist=Coldplay&song=Yellow')
        ->assertOk()
        ->assertJsonStructure(['available']);

    $testCase->getJson('/api/v1/public/lyrics?artist=Coldplay&song=Yellow')
        ->assertOk()
        ->assertJsonStructure(['status', 'data']);
});
