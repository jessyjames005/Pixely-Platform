<?php

/**
 * Functional tests for the Music track metadata API and favorites backfill.
 */

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Core\Users\Models\UserFavorite;
use App\Extensions\Music\Models\TrackMeta;
use App\Extensions\Music\Providers\MusicServiceProvider;
use App\Extensions\Music\Services\TrackMetaService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IntegrationHub\HubFixture;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

const TRACK_META_URL = '/api/v1/me/music/track-meta';

beforeEach(function (): void {
    app()->register(MusicServiceProvider::class);

    if (! Schema::hasTable('music_track_meta')) {
        app(ExtensionMigrationRunner::class)->migrate('music');
    }

    HubFixture::youtube();
});

/**
 * A fake YouTube videos.list item.
 *
 * @return array<string, mixed>
 */
function youtube_video_item(string $id, string $title, string $channel, string $published = '2019-06-14T10:00:00Z', string $duration = 'PT3M21S'): array
{
    return [
        'id' => $id,
        'snippet' => [
            'title' => $title,
            'channelTitle' => $channel,
            'publishedAt' => $published,
            'thumbnails' => ['medium' => ['url' => "https://i.ytimg.com/vi/{$id}/mqdefault.jpg"]],
        ],
        'contentDetails' => ['duration' => $duration],
    ];
}

function fake_youtube(array $items, int $status = 200): void
{
    Http::fake(['www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => $items], $status)]);
}

it('requires authentication', function (): void {
    /** @var TestCase $this */
    $this->getJson(TRACK_META_URL . '?ids=dQw4w9WgXcQ')->assertUnauthorized();
});

it('returns clean title, artist, duration and year, then serves them from the cache', function (): void {
    /** @var TestCase $this */
    fake_youtube([
        youtube_video_item('dQw4w9WgXcQ', 'Rick Astley - Never Gonna Give You Up (Official Video)', 'Rick Astley', '2009-10-25T06:57:33Z', 'PT3M33S'),
        youtube_video_item('abcdefghijk', 'Hello', 'Adele - Topic', '2015-10-23T00:00:00Z', 'PT1H2M3S'),
    ]);
    $this->actingAs(User::factory()->create());

    $first = $this->getJson(TRACK_META_URL . '?ids=dQw4w9WgXcQ,abcdefghijk')->assertOk();

    $first->assertJsonPath('data.dQw4w9WgXcQ.title', 'Never Gonna Give You Up')
        ->assertJsonPath('data.dQw4w9WgXcQ.artist', 'Rick Astley')
        ->assertJsonPath('data.dQw4w9WgXcQ.duration_ms', 213000)
        ->assertJsonPath('data.dQw4w9WgXcQ.release_year', 2009)
        ->assertJsonPath('data.dQw4w9WgXcQ.year_source', 'upload')
        ->assertJsonPath('data.abcdefghijk.artist', 'Adele')
        ->assertJsonPath('data.abcdefghijk.year_source', 'release')
        ->assertJsonPath('data.abcdefghijk.duration_ms', 3723000);

    // Second call: everything is cached, YouTube is not asked again.
    $this->getJson(TRACK_META_URL . '?ids=dQw4w9WgXcQ,abcdefghijk')->assertOk();
    Http::assertSentCount(1);
    expect(TrackMeta::query()->count())->toBe(2);
});

it('only asks YouTube for the videos it does not know yet', function (): void {
    /** @var TestCase $this */
    TrackMeta::create(['youtube_video_id' => 'knownvideo1', 'title' => 'Known', 'artist' => 'Someone']);
    fake_youtube([youtube_video_item('newvideo001', 'New Song', 'New Artist')]);
    $this->actingAs(User::factory()->create());

    $this->getJson(TRACK_META_URL . '?ids=knownvideo1,newvideo001')
        ->assertOk()
        ->assertJsonPath('data.knownvideo1.title', 'Known')
        ->assertJsonPath('data.newvideo001.title', 'New Song');

    Http::assertSent(fn ($request): bool => str_contains((string) $request->url(), 'id=newvideo001')
        && ! str_contains((string) $request->url(), 'knownvideo1'));
});

it('answers with an empty result, and stores nothing, when YouTube fails', function (): void {
    /** @var TestCase $this */
    fake_youtube([], 500);
    $this->actingAs(User::factory()->create());

    $this->getJson(TRACK_META_URL . '?ids=dQw4w9WgXcQ')->assertOk()->assertExactJson(['data' => []]);

    expect(TrackMeta::query()->count())->toBe(0);
});

it('skips videos YouTube does not return', function (): void {
    /** @var TestCase $this */
    fake_youtube([]);
    $this->actingAs(User::factory()->create());

    $this->getJson(TRACK_META_URL . '?ids=removedvid1')->assertOk()->assertExactJson(['data' => []]);
});

it('validates the ids parameter', function (): void {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create());

    $this->getJson(TRACK_META_URL)->assertUnprocessable();
    $this->getJson(TRACK_META_URL . '?ids=bad%20id!')->assertUnprocessable();
    $this->getJson(TRACK_META_URL . '?ids=' . implode(',', array_map(fn (int $i): string => 'video' . str_pad((string) $i, 6, '0', STR_PAD_LEFT), range(1, TrackMetaService::MAX_IDS + 1))))
        ->assertUnprocessable();
});

it('parses ISO 8601 durations', function (): void {
    expect(TrackMetaService::parseIsoDuration('PT3M21S'))->toBe(201000)
        ->and(TrackMetaService::parseIsoDuration('PT1H'))->toBe(3600000)
        ->and(TrackMetaService::parseIsoDuration('PT45S'))->toBe(45000)
        ->and(TrackMetaService::parseIsoDuration('P0D'))->toBeNull()
        ->and(TrackMetaService::parseIsoDuration('garbage'))->toBeNull();
});

it('completes the metadata of existing favorites without overwriting what is there', function (): void {
    fake_youtube([youtube_video_item('dQw4w9WgXcQ', 'Rick Astley - Never Gonna Give You Up (Official Video)', 'Rick Astley', '2009-10-25T06:57:33Z', 'PT3M33S')]);
    $user = User::factory()->create();
    $incomplete = UserFavorite::create([
        'user_id' => $user->id,
        'resource_type' => 'music.track',
        'resource_id' => 'dQw4w9WgXcQ',
        'metadata' => ['title' => 'My own title', 'artist' => null, 'source_type' => 'youtube'],
    ]);
    $complete = UserFavorite::create([
        'user_id' => $user->id,
        'resource_type' => 'music.track',
        'resource_id' => 'completevid1',
        'metadata' => ['title' => 'Done', 'duration_ms' => 1000, 'release_year' => 2000],
    ]);
    $other = UserFavorite::create(['user_id' => $user->id, 'resource_type' => 'gallery.photo', 'resource_id' => '12', 'metadata' => null]);

    Artisan::call('music:backfill-favorites', ['--dry-run' => true]);
    expect($incomplete->fresh()->metadata)->not->toHaveKey('duration_ms');

    Artisan::call('music:backfill-favorites');

    $metadata = $incomplete->fresh()->metadata;
    expect($metadata['title'])->toBe('My own title')
        ->and($metadata['artist'])->toBe('Rick Astley')
        ->and($metadata['duration_ms'])->toBe(213000)
        ->and($metadata['release_year'])->toBe(2009)
        ->and($metadata['youtube_video_id'])->toBe('dQw4w9WgXcQ')
        ->and($complete->fresh()->metadata)->toBe(['title' => 'Done', 'duration_ms' => 1000, 'release_year' => 2000])
        ->and($other->fresh()->metadata)->toBeNull();
});
