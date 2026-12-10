<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\tests\Functional;

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\MediaConverter\Models\Conversion;
use App\Extensions\MediaConverter\Providers\MediaConverterServiceProvider;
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

    /**
     * Ensure validation catches missing parameters or unconfirmed rights.
     */
    public function test_it_validates_conversion_requests(): void
    {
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
        $response = $this->getJson('/api/v1/public/media-converter/conversions/00000000-0000-0000-0000-000000000000');

        $response->assertStatus(404)
            ->assertJsonPath('code', 'CONVERSION_NOT_FOUND');
    }
}
