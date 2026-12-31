<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Blind test tracks from public Deezer playlists (no key). Period, origin and
 * style are playlist search words, so the filtering is approximate.
 */
class BlindTestService
{
    public const STYLES = ['pop' => 'pop', 'rock' => 'rock', 'rnb' => 'r&b', 'rap' => 'rap', 'electro' => 'electro', 'disco' => 'disco'];

    public const ORIGINS = ['fr' => 'chanson française', 'intl' => 'international'];

    /** @return array{rounds: list<array<string,mixed>>, pool: list<array{title:string,artist:string}>} */
    public function game(?int $from, ?int $to, ?string $origin, ?string $style, int $rounds, bool $withYear): array
    {
        $words = trim((self::STYLES[$style] ?? '') . ' ' . (self::ORIGINS[$origin] ?? ''));
        $years = [];
        if ($from !== null || $to !== null) {
            $range = range($from ?? $to, $to ?? $from);
            shuffle($range);
            $years = array_slice($range, 0, 4);
        }
        $queries = $years === []
            ? [trim('hits ' . $words)]
            : array_map(static fn (int $year): string => trim("hits {$year} {$words}"), $years);

        $tracks = [];
        foreach ($queries as $query) {
            foreach ($this->tracks($query) as $track) {
                $tracks[mb_strtolower($track['artist'] . '|' . $track['title'])] = $track;
            }
        }
        if (count($tracks) < 4) {
            throw new RuntimeException('Not enough tracks for these settings.');
        }
        $tracks = array_values($tracks);
        shuffle($tracks);

        $selected = [];
        foreach ($tracks as $track) {
            if ($withYear) {
                $track['year'] = $this->releaseYear($track['id']);
                if ($track['year'] === null) {
                    continue;
                }
            }
            $selected[] = $track;
            if (count($selected) === $rounds) {
                break;
            }
        }
        if ($selected === []) {
            throw new RuntimeException('No playable track.');
        }

        return [
            'rounds' => $selected,
            'pool' => array_map(static fn (array $t): array => ['title' => $t['title'], 'artist' => $t['artist']], $tracks),
        ];
    }

    /** Preview links are signed and expire, hence the short cache. */
    private function tracks(string $query): array
    {
        $key = 'music:blindtest:' . sha1($query);
        if (is_array($cached = Cache::get($key))) {
            return $cached;
        }
        $playlists = $this->get('search/playlist', ['q' => $query, 'limit' => 2])['data'] ?? [];
        $tracks = [];
        foreach ($playlists as $playlist) {
            foreach ($this->get('playlist/' . (int) $playlist['id'] . '/tracks', ['limit' => 100])['data'] ?? [] as $row) {
                if (!empty($row['preview']) && !empty($row['title']) && !empty($row['artist']['name'])) {
                    $tracks[] = [
                        'id' => (int) $row['id'],
                        'title' => (string) ($row['title_short'] ?? $row['title']),
                        'artist' => (string) $row['artist']['name'],
                        'preview' => (string) $row['preview'],
                    ];
                }
            }
        }
        if ($tracks !== []) {
            Cache::put($key, $tracks, now()->addMinutes(10));
        }

        return $tracks;
    }

    /** Release date known to Deezer: a reissue can be later than the original. */
    private function releaseYear(int $id): ?int
    {
        return Cache::remember("music:blindtest:year:{$id}", now()->addDays(7), function () use ($id): int {
            return (int) substr((string) ($this->get("track/{$id}")['release_date'] ?? ''), 0, 4);
        }) ?: null;
    }

    private function get(string $path, array $query = []): array
    {
        return (array) Http::timeout(8)->get("https://api.deezer.com/{$path}", $query)->throw()->json();
    }
}
