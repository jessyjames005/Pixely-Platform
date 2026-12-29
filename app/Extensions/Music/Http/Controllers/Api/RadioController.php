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
}
