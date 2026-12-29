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

it('builds a game from a playlist', function (): void {
    $rows = array_map(static fn (int $i): array => [
        'id' => $i, 'title' => "T{$i}", 'preview' => 'https://example.test/a.mp3', 'artist' => ['name' => "A{$i}"],
    ], range(1, 6));
    Http::fake([
        'api.deezer.com/search/playlist*' => Http::response(['data' => [['id' => 9]]]),
        'api.deezer.com/playlist/9/tracks*' => Http::response(['data' => $rows]),
    ]);

    $this->getJson('/api/v1/public/music/blindtest?rounds=5')
        ->assertOk()
        ->assertJsonCount(5, 'data.rounds');
});

it('rejects a year before 1970', function (): void {
    $this->getJson('/api/v1/public/music/blindtest?from=1950')->assertStatus(422);
});
