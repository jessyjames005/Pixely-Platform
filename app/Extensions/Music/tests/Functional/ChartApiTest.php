<?php

declare(strict_types=1);

use App\Extensions\Music\Providers\MusicServiceProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    app()->register(MusicServiceProvider::class);
    Cache::flush();
});

it('returns the ranked France chart', function (): void {
    Http::fake(['rss.marketingtools.apple.com/*' => Http::response([
        'feed' => ['results' => [['name' => 'Titre', 'artistName' => 'Artiste']]],
    ])]);

    $this->getJson('/api/v1/public/music/charts/tracks')
        ->assertOk()
        ->assertJsonPath('data.0.rank', 1)
        ->assertJsonPath('meta.source', 'apple');
});

it('reports a failing provider', function (): void {
    Http::fake(['*' => Http::response([], 500)]);

    $this->getJson('/api/v1/public/music/charts/albums')->assertStatus(503);
});

it('refuses the year filter without a Last.fm key', function (): void {
    config(['services.lastfm.key' => null]);

    $this->getJson('/api/v1/public/music/charts/tracks?year=1999')
        ->assertStatus(503)
        ->assertJsonPath('code', 'year_filter_unavailable');
});
