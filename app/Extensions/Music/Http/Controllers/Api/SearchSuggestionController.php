<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Autocomplete from YouTube's suggestion endpoint (unofficial, no quota). */
final class SearchSuggestionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->validate(['q' => ['required', 'string', 'max:100']])['q']);
        $key = 'music:suggest:' . sha1(mb_strtolower($query));

        if (!is_array($items = Cache::get($key))) {
            try {
                $body = Http::timeout(3)->get('https://suggestqueries.google.com/complete/search', [
                    'client' => 'firefox', 'ds' => 'yt', 'ie' => 'utf8', 'oe' => 'utf8',
                    'hl' => app()->getLocale(), 'q' => $query,
                ])->throw()->json();
                $items = array_slice(array_values(array_filter((array) ($body[1] ?? []), 'is_string')), 0, 10);
                Cache::put($key, $items, now()->addHour());
            } catch (Throwable) {
                // Autocomplete is a convenience: the search itself still works.
                $items = [];
            }
        }

        return response()->json(['data' => $items]);
    }
}
