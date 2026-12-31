<?php

/**
 * Functional tests for the public Music search and capabilities endpoints.
 */

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\Music\Models\Artist;
use App\Extensions\Music\Models\Track;
use App\Extensions\Music\Models\TrackMeta;
use App\Extensions\Music\Providers\MusicServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IntegrationHub\HubFixture;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->register(MusicServiceProvider::class);

    if (! Schema::hasColumn('music_track_meta', 'kind')) {
        app(ExtensionMigrationRunner::class)->migrate('music');
    }

    HubFixture::youtube();
    Cache::flush();
});

/**
 * Fakes a search returning the given ids, then the video details.
 *
 * @param  list<array{0: string, 1: string, 2: string, 3: string}>  $videos  [id, title, channel, duration]
 */
function fake_music_search(array $videos, int $searchStatus = 200): void
{
    Http::fake([
        'www.googleapis.com/youtube/v3/search*' => Http::response(
            ['items' => array_map(static fn (array $v): array => ['id' => ['videoId' => $v[0]]], $videos)],
            $searchStatus,
        ),
        'www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => array_map(static fn (array $v): array => [
                'id' => $v[0],
                'snippet' => [
                    'title' => $v[1],
                    'channelTitle' => $v[2],
                    'categoryId' => '10',
                    'publishedAt' => '2011-02-14T00:00:00Z',
                    'thumbnails' => ['medium' => ['url' => "https://i.ytimg.com/vi/{$v[0]}/mqdefault.jpg"]],
                ],
                'contentDetails' => ['duration' => $v[3]],
            ], $videos),
        ]),
    ]);
}

const SEARCH_URL = '/api/v1/public/music/youtube-search';

it('returns clean, classified results in relevance order for guests', function (): void {
    /** @var TestCase $this */
    fake_music_search([
        ['firstvid001', 'Foster The People - Pumped Up Kicks (Official Video)', 'fosterthepeopleVEVO', 'PT4M13S'],
        ['secondvid02', 'Pumped Up Kicks (Live at Glastonbury)', 'BBC', 'PT5M'],
    ]);

    $response = $this->getJson(SEARCH_URL . '?q=pumped+up+kicks')->assertOk();

    $response->assertJsonPath('data.0.id', 'firstvid001')
        ->assertJsonPath('data.0.title', 'Pumped Up Kicks')
        ->assertJsonPath('data.0.artist.name', 'Foster The People')
        ->assertJsonPath('data.0.duration_ms', 253000)
        ->assertJsonPath('data.0.release_year', 2011)
        ->assertJsonPath('data.0.kind', 'song')
        ->assertJsonPath('data.0.source_type', 'youtube')
        ->assertJsonPath('data.1.kind', 'video');

    Http::assertSent(fn ($request): bool => str_contains((string) $request->url(), '/search') && str_contains((string) $request->url(), 'videoEmbeddable=true'));
});

it('asks YouTube only once for the same query (quota)', function (): void {
    /** @var TestCase $this */
    fake_music_search([['firstvid001', 'A - B', 'A', 'PT3M']]);

    $this->getJson(SEARCH_URL . '?q=Daft+Punk')->assertOk();
    $this->getJson(SEARCH_URL . '?q=%20daft%20punk%20')->assertOk()->assertJsonCount(1, 'data');

    Http::assertSentCount(2); // one search + one details call
});

it('reports the provider as unavailable and caches nothing when the search fails', function (): void {
    /** @var TestCase $this */
    fake_music_search([], 403);

    $this->getJson(SEARCH_URL . '?q=anything')->assertStatus(503)->assertJsonPath('code', 'YOUTUBE_PROVIDER_UNAVAILABLE');

    expect(TrackMeta::query()->count())->toBe(0);
});

it('says the site has no local library until a public non-YouTube track exists', function (): void {
    /** @var TestCase $this */
    $this->getJson('/api/v1/public/music/capabilities')->assertOk()->assertJsonPath('data.local_library', false);

    $artist = Artist::query()->create(['name' => 'Local Artist']);
    $track = Track::query()->create([
        'title' => 'Draft',
        'artist_id' => $artist->id,
        'source_type' => 'local',
        'rights_status' => 'unknown',
        'visibility' => 'public',
        'status' => 'ready',
    ]);
    // A YouTube track or a track with unknown rights does not count.
    Track::query()->create(['title' => 'Clip', 'artist_id' => $artist->id, 'source_type' => 'youtube', 'rights_status' => 'owned', 'visibility' => 'public', 'status' => 'ready']);
    Cache::flush();
    $this->getJson('/api/v1/public/music/capabilities')->assertJsonPath('data.local_library', false);

    $track->update(['rights_status' => 'owned', 'visibility' => 'public']);
    Cache::flush();
    $this->getJson('/api/v1/public/music/capabilities')->assertJsonPath('data.local_library', true);
});
