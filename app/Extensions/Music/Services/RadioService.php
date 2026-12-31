<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** French web radios from the community directory radio-browser.info (no key). */
class RadioService
{
    private const CACHE_KEY = 'music:radios:fr:v2';

    /** @return list<array{id:string,name:string,stream:string,logo:?string}> */
    public function stations(): array
    {
        if (is_array($cached = Cache::get(self::CACHE_KEY))) {
            return $cached;
        }

        $rows = Http::timeout(8)
            ->withUserAgent('PixelyMusic/1.0')
            ->get('https://de1.api.radio-browser.info/json/stations/search', [
                'countrycode' => 'FR',
                'is_https' => 'true',
                'hidebroken' => 'true',
                'order' => 'clickcount',
                'reverse' => 'true',
                'limit' => 500,
            ])->throw()->json();

        $stations = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $stream = (string) ($row['url_resolved'] ?? '');
            $key = mb_strtolower($name);
            // HLS needs an extra player, and plain HTTP is blocked on an HTTPS page.
            if ($name === '' || !str_starts_with($stream, 'https://') || !empty($row['hls']) || isset($stations[$key])) {
                continue;
            }
            $logo = (string) ($row['favicon'] ?? '');
            $stations[$key] = [
                'id' => (string) ($row['stationuuid'] ?? $stream),
                'name' => $name,
                'stream' => $stream,
                'logo' => str_starts_with($logo, 'https://') ? $logo : null,
                'homepage' => str_starts_with((string) ($row['homepage'] ?? ''), 'http') ? (string) $row['homepage'] : null,
                'tags' => array_slice(array_values(array_filter(explode(',', (string) ($row['tags'] ?? '')))), 0, 5),
            ];
        }
        if ($stations === []) {
            throw new RuntimeException('Empty radio directory response.');
        }
        $stations = array_values($stations);
        Cache::put(self::CACHE_KEY, $stations, now()->addHours(6));

        return $stations;
    }

    /** Only a station of the directory can be read, never a caller-supplied URL. */
    public function find(string $id): ?array
    {
        foreach ($this->stations() as $station) {
            if ($station['id'] === $id) {
                return $station;
            }
        }

        return null;
    }

    /**
     * Current title and what was heard before. The history is built from what
     * this site has observed: the stations publish none.
     *
     * @return array{current: ?array<string,mixed>, history: list<array<string,mixed>>, top: list<array{title:string,plays:int}>}
     */
    public function nowPlaying(array $station): array
    {
        $key = 'music:radio:history:' . sha1($station['id']);
        $history = (array) Cache::get($key, []);
        $title = Cache::remember(
            'music:radio:now:' . sha1($station['id']),
            15,
            fn (): string => (string) $this->streamTitle($station['stream']),
        );

        if ($title !== '' && ($history[0]['title'] ?? null) !== $title) {
            array_unshift($history, ['title' => $title, 'at' => now()->toIso8601String()] + $this->describe($title));
            $history = array_slice($history, 0, 100);
            Cache::put($key, $history, now()->addDays(7));
        }

        $plays = array_count_values(array_column($history, 'title'));
        arsort($plays);

        return [
            'current' => $title !== '' ? $history[0] : null,
            'history' => array_slice($history, 0, 30),
            'top' => array_map(
                static fn (string|int $name, int $count): array => ['title' => (string) $name, 'plays' => $count],
                array_keys(array_slice($plays, 0, 10, true)),
                array_slice(array_values($plays), 0, 10),
            ),
        ];
    }

    /** @return list<array{title:string,author:string,image:?string,url:string}> */
    public function podcasts(array $station): array
    {
        return Cache::remember('music:radio:podcasts:' . sha1($station['name']), now()->addDay(), static function () use ($station): array {
            $rows = Http::timeout(8)->get('https://itunes.apple.com/search', [
                'term' => $station['name'], 'media' => 'podcast', 'country' => 'fr', 'limit' => 12,
            ])->throw()->json('results') ?? [];

            return array_values(array_filter(array_map(static fn (array $r): array => [
                'title' => (string) ($r['collectionName'] ?? ''),
                'author' => (string) ($r['artistName'] ?? ''),
                'image' => $r['artworkUrl100'] ?? null,
                'url' => (string) ($r['collectionViewUrl'] ?? ''),
            ], $rows), static fn (array $p): bool => $p['title'] !== '' && str_starts_with($p['url'], 'https://')));
        });
    }

    /** Reads the ICY metadata block that many streams insert between audio bytes. */
    private function streamTitle(string $url): ?string
    {
        try {
            $response = Http::timeout(8)->withHeaders(['Icy-MetaData' => '1'])
                ->withOptions(['stream' => true])->get($url);
            $interval = (int) $response->header('icy-metaint');
            if ($interval < 1 || $interval > 65536) {
                return null;
            }
            $body = $response->toPsrResponse()->getBody();
            $read = static function (int $length) use ($body): string {
                $data = '';
                while (strlen($data) < $length && ! $body->eof()) {
                    $data .= $body->read($length - strlen($data));
                }

                return $data;
            };
            $read($interval);
            $size = ord($read(1) ?: "\0") * 16;
            $meta = $size > 0 ? $read($size) : '';
            $body->close();
            if (! preg_match("/StreamTitle='(.*?)';/s", $meta, $found)) {
                return null;
            }
            $title = mb_check_encoding($found[1], 'UTF-8') ? $found[1] : mb_convert_encoding($found[1], 'UTF-8', 'ISO-8859-1');

            return trim($title, " -\t\n") ?: null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Cover, album, year and genre of a title, when iTunes knows it. */
    private function describe(string $title): array
    {
        try {
            $row = Http::timeout(5)->get('https://itunes.apple.com/search', [
                'term' => str_replace(' - ', ' ', $title), 'media' => 'music', 'country' => 'fr', 'limit' => 1,
            ])->json('results.0');
        } catch (Throwable) {
            $row = null;
        }

        return [
            'image' => $row['artworkUrl100'] ?? null,
            'album' => $row['collectionName'] ?? null,
            'year' => isset($row['releaseDate']) ? substr((string) $row['releaseDate'], 0, 4) : null,
            'genre' => $row['primaryGenreName'] ?? null,
        ];
    }
}
