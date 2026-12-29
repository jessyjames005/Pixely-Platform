<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Blind test tracks: the France top songs with Apple's official 30 s previews. */
final class BlindTestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            if (!is_array($tracks = Cache::get('music:blindtest'))) {
                $ids = Http::timeout(8)
                    ->get('https://rss.marketingtools.apple.com/api/v2/fr/music/most-played/100/songs.json')
                    ->throw()->json('feed.results.*.id');
                $rows = Http::timeout(8)
                    ->get('https://itunes.apple.com/lookup', ['id' => implode(',', (array) $ids), 'country' => 'fr'])
                    ->throw()->json('results');

                $tracks = [];
                foreach ((array) $rows as $row) {
                    if (!empty($row['previewUrl']) && !empty($row['trackName']) && !empty($row['artistName'])) {
                        $tracks[] = ['title' => $row['trackName'], 'artist' => $row['artistName'], 'preview' => $row['previewUrl']];
                    }
                }
                if (count($tracks) < 4) {
                    throw new RuntimeException('Not enough previews.');
                }
                Cache::put('music:blindtest', $tracks, now()->addHours(6));
            }

            return response()->json(['data' => $tracks]);
        } catch (Throwable $exception) {
            Log::warning('Blind test unavailable', ['exception' => $exception::class]);

            return response()->json(['code' => 'blindtest_unavailable'], 503);
        }
    }
}
