<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\tests\Functional;

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\MediaConverter\Models\Conversion;
use App\Extensions\MediaConverter\Providers\MediaConverterServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Functional test for media converter public API endpoints.
 */
final class MediaConverterApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->register(MediaConverterServiceProvider::class);

        if (! Schema::hasTable('media_conversions')) {
            app(ExtensionMigrationRunner::class)->migrate('media-converter');
        }

        \Illuminate\Support\Facades\Route::prefix('api/v1')->group(function (): void {
            require base_path('app/Extensions/MediaConverter/API/routes.php');
        });
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->create());
    }

    /**
     * The public site stays open, but every conversion action needs an account.
     */
    public function test_it_requires_authentication_for_conversion_routes(): void
    {
        $uuid = '00000000-0000-0000-0000-000000000000';

        $this->postJson('/api/v1/public/media-converter/conversions', [])->assertUnauthorized();
        $this->getJson('/api/v1/public/media-converter/conversions/' . $uuid)->assertUnauthorized();
        $this->getJson('/api/v1/public/media-converter/conversions/' . $uuid . '/download')->assertUnauthorized();
        $this->getJson('/api/v1/public/media-converter/batches/' . $uuid)->assertUnauthorized();
        $this->getJson('/api/v1/public/media-converter/batches/' . $uuid . '/download')->assertUnauthorized();
        $this->getJson('/api/v1/public/media-converter/search?q=daft')->assertUnauthorized();
    }

    /**
     * Guests can still ask whether the converter is available.
     */
    public function test_the_availability_probe_stays_public(): void
    {
        $this->getJson('/api/v1/public/media-converter/status')
            ->assertOk()
            ->assertJsonStructure(['data' => ['yt_dlp_available', 'ffmpeg_available']]);
    }

    /**
     * Ensure validation catches missing parameters or unconfirmed rights.
     */
    public function test_it_validates_conversion_requests(): void
    {
        $this->signIn();

        Config::set('media-converter.allowed_source_hosts', ['example.com']);

        $response = $this->postJson('/api/v1/public/media-converter/conversions', [
            'source_url' => 'https://example.com/video.mp4',
            'format' => 'mp3',
            'quality' => 'standard',
            // rights_confirmed omitted
        ]);

        $response->assertStatus(422);
    }

    /**
     * Ensure unlisted hosts are rejected by the source URL policy.
     */
    public function test_it_rejects_unlisted_source_hosts(): void
    {
        $this->signIn();

        Config::set('media-converter.allowed_source_hosts', ['trusted.com']);

        $response = $this->postJson('/api/v1/public/media-converter/conversions', [
            'source_url' => 'https://malicious.com/video.mp4',
            'format' => 'mp3',
            'quality' => 'standard',
            'rights_confirmed' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('code', 'source_host_not_allowed');
    }

    /**
     * Ensure status endpoint returns 404 for unknown conversion UUIDs.
     */
    public function test_it_returns_404_for_unknown_conversion(): void
    {
        $this->signIn();

        $response = $this->getJson('/api/v1/public/media-converter/conversions/00000000-0000-0000-0000-000000000000');

        $response->assertStatus(404)
            ->assertJsonPath('code', 'CONVERSION_NOT_FOUND');
    }

    /**
     * A batch never accepts more items than the configured maximum.
     */
    public function test_it_enforces_the_batch_item_limit(): void
    {
        $this->signIn();

        Config::set('media-converter.max_batch_items', 2);
        $batchId = (string) \Illuminate\Support\Str::uuid();

        for ($i = 0; $i < 2; $i++) {
            Conversion::query()->create([
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'batch_id' => $batchId,
                'status' => 'queued',
                'source_url' => 'https://example.com/video.mp4',
                'format' => 'mp3',
                'quality' => 'standard',
                'rights_confirmed_at' => now(),
                'expires_at' => now()->addHour(),
            ]);
        }

        Config::set('media-converter.allowed_source_hosts', ['example.com']);

        $this->postJson('/api/v1/public/media-converter/conversions', [
            'source_url' => 'https://example.com/video.mp4',
            'format' => 'mp3',
            'quality' => 'standard',
            'rights_confirmed' => true,
            'batch_id' => $batchId,
        ])->assertStatus(422)->assertJsonPath('code', 'batch_limit_reached');
    }

    /**
     * Batch status lists its conversions and the ZIP waits for running ones.
     */
    public function test_it_lists_a_batch_and_blocks_zip_while_running(): void
    {
        $this->signIn();

        $batchId = (string) \Illuminate\Support\Str::uuid();
        Conversion::query()->create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'batch_id' => $batchId,
            'status' => 'processing',
            'source_url' => 'https://example.com/video.mp4',
            'format' => 'mp3',
            'quality' => 'standard',
            'rights_confirmed_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        $this->getJson('/api/v1/public/media-converter/batches/' . $batchId)
            ->assertOk()
            ->assertJsonCount(1, 'data.conversions');

        $this->getJson('/api/v1/public/media-converter/batches/' . $batchId . '/download')
            ->assertStatus(409)
            ->assertJsonPath('code', 'BATCH_NOT_READY');

        $this->getJson('/api/v1/public/media-converter/batches/' . (string) \Illuminate\Support\Str::uuid())
            ->assertNotFound();
    }

    /**
     * The keyword search rejects missing or too short queries before spawning yt-dlp.
     */
    public function test_it_validates_search_queries(): void
    {
        $this->signIn();

        $this->getJson('/api/v1/public/media-converter/search')->assertStatus(422);
        $this->getJson('/api/v1/public/media-converter/search?q=a')->assertStatus(422);
    }
}
