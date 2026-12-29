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

it('keeps only playable HTTPS stations', function (): void {
    Http::fake(['*' => Http::response([
        ['stationuuid' => 'a', 'name' => 'Radio A', 'url_resolved' => 'https://example.test/a', 'hls' => 0],
        ['stationuuid' => 'b', 'name' => 'Radio B', 'url_resolved' => 'http://example.test/b', 'hls' => 0],
        ['stationuuid' => 'c', 'name' => 'Radio C', 'url_resolved' => 'https://example.test/c', 'hls' => 1],
    ])]);

    $this->getJson('/api/v1/public/music/radios')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Radio A');
});

it('reports an unavailable directory', function (): void {
    Http::fake(['*' => Http::response([], 500)]);

    $this->getJson('/api/v1/public/music/radios')->assertStatus(503);
});
