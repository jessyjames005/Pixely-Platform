<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** French web radios from the community directory radio-browser.info (no key). */
class RadioService
{
    private const CACHE_KEY = 'music:radios:fr';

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
                'limit' => 200,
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
            ];
        }
        if ($stations === []) {
            throw new RuntimeException('Empty radio directory response.');
        }
        $stations = array_values($stations);
        Cache::put(self::CACHE_KEY, $stations, now()->addHours(6));

        return $stations;
    }
}
