<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use App\Extensions\Music\Services\TrackMetaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Display metadata (clean title/artist, duration, year) of YouTube videos,
 * for signed-in listeners. Results are cached, so repeated calls are cheap.
 */
final class TrackMetaController
{
    public function index(Request $request, TrackMetaService $service): JsonResponse
    {
        $data = Validator::make($request->query(), [
            'ids' => ['required', 'string', 'max:2000'],
        ])->validate();

        $ids = array_values(array_unique(array_filter(array_map('trim', explode(',', $data['ids'])))));

        if ($ids === [] || count($ids) > TrackMetaService::MAX_IDS) {
            throw ValidationException::withMessages(['ids' => ['Provide between 1 and ' . TrackMetaService::MAX_IDS . ' video ids.']]);
        }

        foreach ($ids as $id) {
            if (! TrackMetaService::isVideoId($id)) {
                throw ValidationException::withMessages(['ids' => ['One of the video ids is not valid.']]);
            }
        }

        $payload = [];

        foreach ($service->resolve($ids) as $id => $meta) {
            $payload[$id] = $meta->toPayload();
        }

        return response()->json(['data' => (object) $payload]);
    }
}
