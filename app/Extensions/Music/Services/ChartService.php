<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Read-only charts. Current rankings come from Apple's France RSS feed; the
 * per-year list comes from Last.fm tags (global popularity, not a historical chart).
 * Only successful, non-empty answers are cached; nothing is made up on failure.
 */
class ChartService
{
    private const APPLE = 'https://rss.marketingtools.apple.com/api/v2/fr/music/most-played/50/';

    /** @return list<array{rank:int,title:string,artist:string,image:?string}> */
    public function current(string $type): array
    {
        return $this->remember("apple:{$type}", 6, function () use ($type): array {
            $rows = Http::timeout(8)->get(self::APPLE . $type . '.json')->throw()->json('feed.results');

            return $this->rows($rows, static fn (array $r): array => [
                $r['name'] ?? '', $r['artistName'] ?? '', $r['artworkUrl100'] ?? null,
            ]);
        });
    }

    public function yearAvailable(): bool
    {
        return (string) config('services.lastfm.key') !== '';
    }

    /** @return list<array{rank:int,title:string,artist:string,image:?string}> */
    public function byYear(int $year): array
    {
        return $this->remember("lastfm:{$year}", 24, function () use ($year): array {
            $rows = Http::timeout(8)->get('https://ws.audioscrobbler.com/2.0/', [
                'method' => 'tag.gettoptracks',
                'tag' => (string) $year,
                'limit' => 50,
                'format' => 'json',
                'api_key' => (string) config('services.lastfm.key'),
            ])->throw()->json('tracks.track');

            // Last.fm artwork is mostly a placeholder image, so none is returned.
            return $this->rows($rows, static fn (array $r): array => [
                $r['name'] ?? '', $r['artist']['name'] ?? '', null,
            ]);
        });
    }

    private function remember(string $key, int $hours, callable $load): array
    {
        $key = 'music:charts:' . $key;
        if (is_array($cached = Cache::get($key))) {
            return $cached;
        }
        $items = $load();
        if ($items === []) {
            throw new RuntimeException('Empty chart response.');
        }
        Cache::put($key, $items, now()->addHours($hours));

        return $items;
    }

    private function rows(mixed $rows, callable $map): array
    {
        $items = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            [$title, $artist, $image] = $map((array) $row);
            if ($title !== '' && $artist !== '') {
                $items[] = ['rank' => count($items) + 1, 'title' => $title, 'artist' => $artist, 'image' => $image];
            }
        }

        return $items;
    }
}
