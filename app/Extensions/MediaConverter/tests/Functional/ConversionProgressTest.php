<?php

/**
 * Tests for the live conversion progress: tracker, API payload and a real
 * ffmpeg run (skipped when ffmpeg is not installed).
 */

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\MediaConverter\Models\Conversion;
use App\Extensions\MediaConverter\Providers\MediaConverterServiceProvider;
use App\Extensions\MediaConverter\Services\ConversionProcessor;
use App\Extensions\MediaConverter\Services\ConversionProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->register(MediaConverterServiceProvider::class);

    if (! Schema::hasTable('media_conversions')) {
        app(ExtensionMigrationRunner::class)->migrate('media-converter');
    }

    Cache::flush();
});

function make_conversion(string $status, array $overrides = []): Conversion
{
    return Conversion::query()->create($overrides + [
        'uuid' => (string) Str::uuid(),
        'status' => $status,
        'source_url' => 'https://example.com/video.mp4',
        'format' => 'mp3',
        'quality' => 'standard',
        'rights_confirmed_at' => now(),
        'expires_at' => now()->addHour(),
    ]);
}

function ffmpeg_available(): bool
{
    $process = new Process([(string) config('media-converter.ffmpeg_binary', 'ffmpeg'), '-version']);

    try {
        $process->run();
    } catch (Throwable) {
        return false;
    }

    return $process->isSuccessful();
}

it('keeps progress between 0 and 99 and never lets it go back', function (): void {
    $progress = new ConversionProgress();
    $uuid = (string) Str::uuid();

    $progress->report($uuid, 40.7, ConversionProgress::PHASE_DOWNLOAD);
    expect($progress->snapshot($uuid))->toBe(['percent' => 40, 'phase' => 'download']);

    // A lower value (e.g. the audio stream restarting at 0 %) does not move the bar back.
    $progress->report($uuid, 10, ConversionProgress::PHASE_CONVERT);
    expect($progress->snapshot($uuid)['percent'])->toBe(40)
        ->and($progress->snapshot($uuid)['phase'])->toBe('convert');

    $progress->report($uuid, 250, ConversionProgress::PHASE_CONVERT);
    expect($progress->snapshot($uuid)['percent'])->toBe(99);

    $progress->complete($uuid);
    expect($progress->snapshot($uuid))->toBe(['percent' => 100, 'phase' => 'done']);
});

it('knows nothing about a conversion that never reported', function (): void {
    expect((new ConversionProgress())->snapshot((string) Str::uuid()))->toBeNull();
});

it('exposes the progress in the conversion status payload', function (): void {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create());

    $queued = make_conversion('queued');
    $running = make_conversion('processing');
    $silent = make_conversion('processing');
    $done = make_conversion('completed');
    $failed = make_conversion('failed', ['error_code' => 'conversion_failed']);

    (new ConversionProgress())->report($running->uuid, 63, ConversionProgress::PHASE_CONVERT);

    $status = fn (Conversion $c) => $this->getJson('/api/v1/public/media-converter/conversions/' . $c->uuid);

    $status($queued)->assertOk()->assertJsonPath('data.progress', 0)->assertJsonPath('data.phase', 'queued');
    $status($running)->assertOk()->assertJsonPath('data.progress', 63)->assertJsonPath('data.phase', 'convert');
    $status($silent)->assertOk()->assertJsonPath('data.progress', 0)->assertJsonPath('data.phase', 'download');
    $status($done)->assertOk()->assertJsonPath('data.progress', 100)->assertJsonPath('data.phase', 'done');
    $status($failed)->assertOk()->assertJsonPath('data.progress', null)->assertJsonPath('data.phase', null);
});

it('reports progress while really converting a file and ends at 100 %', function (): void {
    /** @var TestCase $this */
    Storage::fake('local');
    $this->actingAs(User::factory()->create());

    $relative = 'media-converter/source/' . Str::uuid() . '.m4a';
    $absolute = Storage::disk('local')->path($relative);
    @mkdir(dirname($absolute), 0775, true);

    $generate = new Process([
        (string) config('media-converter.ffmpeg_binary', 'ffmpeg'),
        '-nostdin', '-hide_banner', '-loglevel', 'error', '-y',
        '-f', 'lavfi', '-i', 'sine=frequency=440:duration=6',
        '-c:a', 'aac', $absolute,
    ]);
    $generate->mustRun();

    $conversion = make_conversion('processing', [
        'source_url' => null,
        'source_disk' => 'local',
        'source_path' => $relative,
        'source_mime' => 'audio/mp4',
    ]);

    app(ConversionProcessor::class)->process($conversion);

    $conversion->refresh();
    expect($conversion->status)->toBe('completed')
        ->and(app(ConversionProgress::class)->snapshot($conversion->uuid))->toBe(['percent' => 100, 'phase' => 'done'])
        ->and(Storage::disk('local')->exists($conversion->output_path))->toBeTrue();
})->skip(fn (): bool => ! ffmpeg_available(), 'ffmpeg is not installed');
