<?php

/**
 * Tests for the signed-in user's own conversion history.
 */

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\MediaConverter\Jobs\ConvertMedia;
use App\Extensions\MediaConverter\Models\Conversion;
use App\Extensions\MediaConverter\Providers\MediaConverterServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

const USER_CONVERSIONS_URL = '/api/v1/me/media-converter/conversions';

beforeEach(function (): void {
    app()->register(MediaConverterServiceProvider::class);

    if (! Schema::hasColumn('media_conversions', 'user_id')) {
        app(ExtensionMigrationRunner::class)->migrate('media-converter');
    }
});

function owned_conversion(User $user, string $status, array $overrides = []): Conversion
{
    return Conversion::query()->create($overrides + [
        'uuid' => (string) Str::uuid(),
        'user_id' => $user->id,
        'status' => $status,
        'source_url' => 'https://example.com/video.mp4',
        'format' => 'mp3',
        'quality' => 'standard',
        'title' => 'Some song',
        'artist' => 'Some artist',
        'rights_confirmed_at' => now(),
        'expires_at' => now()->addHour(),
    ]);
}

it('requires authentication', function (): void {
    /** @var TestCase $this */
    $this->getJson(USER_CONVERSIONS_URL)->assertUnauthorized();
});

it('lists only the conversions of the signed-in user, newest first', function (): void {
    /** @var TestCase $this */
    $me = User::factory()->create();
    $other = User::factory()->create();
    $old = owned_conversion($me, 'completed', ['title' => 'Old', 'created_at' => now()->subDay()]);
    $recent = owned_conversion($me, 'processing', ['title' => 'Recent']);
    owned_conversion($other, 'completed', ['title' => 'Not mine']);
    owned_conversion($me, 'completed', ['title' => 'Legacy owner-less'])->update(['user_id' => null]);

    $this->actingAs($me);

    $response = $this->getJson(USER_CONVERSIONS_URL)->assertOk()->assertJsonCount(2, 'data');

    expect(collect($response->json('data'))->pluck('title')->all())->toBe(['Recent', 'Old'])
        ->and($response->json('data.0.id'))->toBe($recent->uuid)
        ->and($response->json('data.1.id'))->toBe($old->uuid);
});

it('offers a download only for finished conversions that have not expired', function (): void {
    /** @var TestCase $this */
    $me = User::factory()->create();
    $done = owned_conversion($me, 'completed');
    $expired = owned_conversion($me, 'completed', ['expires_at' => now()->subMinute()]);
    $failed = owned_conversion($me, 'failed', ['error_code' => 'conversion_failed']);
    $running = owned_conversion($me, 'processing');

    $this->actingAs($me);
    $byId = collect($this->getJson(USER_CONVERSIONS_URL)->assertOk()->json('data'))->keyBy('id');

    expect($byId[$done->uuid]['download_url'])->toEndWith("/conversions/{$done->uuid}/download")
        ->and($byId[$expired->uuid]['status'])->toBe('expired')
        ->and($byId[$expired->uuid]['download_url'])->toBeNull()
        ->and($byId[$failed->uuid]['status'])->toBe('failed')
        ->and($byId[$failed->uuid]['error_code'])->toBe('conversion_failed')
        ->and($byId[$failed->uuid]['download_url'])->toBeNull()
        ->and($byId[$running->uuid]['download_url'])->toBeNull();
});

it('returns at most the 50 latest conversions', function (): void {
    /** @var TestCase $this */
    $me = User::factory()->create();

    foreach (range(1, 55) as $i) {
        owned_conversion($me, 'completed', ['title' => "Song {$i}", 'created_at' => now()->subMinutes(60 - $i)]);
    }

    $this->actingAs($me);

    $titles = collect($this->getJson(USER_CONVERSIONS_URL)->assertOk()->json('data'))->pluck('title');

    expect($titles)->toHaveCount(50)
        ->and($titles->first())->toBe('Song 55')
        ->and($titles->contains('Song 1'))->toBeFalse();
});

it('records who requested a conversion', function (): void {
    /** @var TestCase $this */
    Queue::fake();
    Storage::fake('local');
    $me = User::factory()->create();
    $this->actingAs($me);

    $response = $this->post('/api/v1/public/media-converter/conversions', [
        'media_file' => UploadedFile::fake()->create('song.mp3', 120, 'audio/mpeg'),
        'format' => 'mp3',
        'quality' => 'standard',
        'rights_confirmed' => '1',
    ], ['Accept' => 'application/json']);

    $response->assertStatus(202);
    Queue::assertPushed(ConvertMedia::class);
    expect(Conversion::query()->where('uuid', $response->json('data.id'))->value('user_id'))->toBe($me->id);
});
