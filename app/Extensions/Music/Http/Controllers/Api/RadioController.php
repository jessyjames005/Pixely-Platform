<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use App\Extensions\Music\Services\RadioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Throwable;

final class RadioController extends Controller
{
    public function index(RadioService $radios): JsonResponse
    {
        try {
            return response()->json(['data' => $radios->stations()]);
        } catch (Throwable $exception) {
            Log::warning('Radio directory unavailable', ['exception' => $exception::class]);

            return response()->json(['code' => 'radios_unavailable'], 503);
        }
    }

    public function now(string $id, RadioService $radios): JsonResponse
    {
        return $this->station($id, $radios, fn (array $s): array => $radios->nowPlaying($s));
    }

    public function podcasts(string $id, RadioService $radios): JsonResponse
    {
        return $this->station($id, $radios, fn (array $s): array => $radios->podcasts($s));
    }

    private function station(string $id, RadioService $radios, callable $load): JsonResponse
    {
        try {
            $station = $radios->find($id);

            return $station === null
                ? response()->json(['code' => 'radio_not_found'], 404)
                : response()->json(['data' => $load($station)]);
        } catch (Throwable $exception) {
            Log::warning('Radio details unavailable', ['exception' => $exception::class]);

            return response()->json(['code' => 'radios_unavailable'], 503);
        }
    }
}
