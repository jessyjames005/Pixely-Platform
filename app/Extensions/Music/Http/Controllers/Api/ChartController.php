<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use App\Extensions\Music\Services\ChartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Public charts of the Pixely Music site. */
final class ChartController extends Controller
{
    public function tracks(Request $request, ChartService $charts): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['sometimes', 'integer', 'min:1950', 'max:' . now()->year],
        ]);
        $year = isset($validated['year']) ? (int) $validated['year'] : null;

        if ($year !== null && !$charts->yearAvailable()) {
            return response()->json(['code' => 'year_filter_unavailable'], 503);
        }

        return $this->respond(
            fn (): array => $year === null ? $charts->current('songs') : $charts->byYear($year),
            $year === null ? 'apple' : 'lastfm',
        );
    }

    public function albums(ChartService $charts): JsonResponse
    {
        return $this->respond(fn (): array => $charts->current('albums'), 'apple');
    }

    private function respond(callable $load, string $source): JsonResponse
    {
        try {
            return response()->json(['data' => $load(), 'meta' => ['source' => $source]]);
        } catch (Throwable $exception) {
            // The class only: an HTTP exception message can carry the API key.
            Log::warning('Music chart unavailable', ['source' => $source, 'exception' => $exception::class]);

            return response()->json(['code' => 'chart_unavailable'], 503);
        }
    }
}
