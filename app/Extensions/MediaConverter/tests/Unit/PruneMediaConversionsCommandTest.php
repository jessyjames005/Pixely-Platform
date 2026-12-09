<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\tests\Unit;

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\MediaConverter\Models\Conversion;
use App\Extensions\MediaConverter\Providers\MediaConverterServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Unit test suite for PruneMediaConversionsCommand.
 */
final class PruneMediaConversionsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->register(MediaConverterServiceProvider::class);

        if (! Schema::hasTable('media_conversions')) {
            app(ExtensionMigrationRunner::class)->migrate('media-converter');
        }
    }

    /**
     * Test that expired conversions are pruned by the artisan command.
     */
    public function test_it_prunes_expired_conversions(): void
    {
        // Create an expired conversion (expires_at in the past).
        $expired = Conversion::create([
            'uuid' => '11111111-1111-1111-1111-111111111111',
            'status' => 'expired',
            'source_url' => 'https://example.com/test.mp4',
            'format' => 'mp3',
            'quality' => 'standard',
            'rights_confirmed_at' => now(),
            'expires_at' => now()->subMinutes(10),
        ]);

        // Create a valid conversion (expires_at in the future).
        $valid = Conversion::create([
            'uuid' => '222-222-222-222-222',
            'status' => 'ready',
            'source_url' => 'https://example.com/test2.mp4',
            'format' => 'mp3',
            'quality' => 'standard',
            'rights_confirmed_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->assertDatabaseHas('media_conversions', ['id' => $expired->id]);
        $this->assertDatabaseHas('media_conversions', ['id' => $valid->id]);

        // Run the prune command.
        $this->artisan('media-converter:prune')
            ->assertExitCode(0);

        // Expired should be deleted, valid should remain.
        $this->assertDatabaseMissing('media_conversions', ['id' => $expired->id]);
        $this->assertDatabaseHas('media_conversions', ['id' => $valid->id]);
    }
}
