<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use App\Extensions\Music\Services\BlindTestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

final class BlindTestController extends Controller
{
    public function __invoke(Request $request, BlindTestService $blindTest): JsonResponse
    {
        $year = ['nullable', 'integer', 'min:1970', 'max:' . now()->year];
        $data = $request->validate([
            'from' => $year,
            'to' => $year,
            'origin' => ['nullable', Rule::in(array_keys(BlindTestService::ORIGINS))],
            'style' => ['nullable', Rule::in(array_keys(BlindTestService::STYLES))],
            'mode' => ['nullable', Rule::in(['both', 'title', 'artist', 'year'])],
            'rounds' => ['nullable', 'integer', 'min:5', 'max:20'],
        ]);
        $from = isset($data['from']) ? (int) $data['from'] : null;
        $to = isset($data['to']) ? (int) $data['to'] : null;
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        try {
            return response()->json(['data' => $blindTest->game(
                $from,
                $to,
                $data['origin'] ?? null,
                $data['style'] ?? null,
                (int) ($data['rounds'] ?? 10),
                ($data['mode'] ?? null) === 'year',
            )]);
        } catch (Throwable $exception) {
            Log::warning('Blind test unavailable', ['exception' => $exception::class]);

            return response()->json(['code' => 'blindtest_unavailable'], 503);
        }
    }
}
