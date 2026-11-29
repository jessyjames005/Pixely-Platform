<?php

declare(strict_types=1);

namespace App\Extensions\Lyrics\Http\Controllers\Api;

use App\Extensions\Lyrics\Services\LyricsAggregatorService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Handles Lyrics aggregation and multi-sync API requests.
 */
#[Group('Lyrics', weight: 10)]
final class LyricsController
{
    public function __construct(
        private readonly LyricsAggregatorService $aggregator,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $artist = (string) $request->query('artist', '');
        $title = (string) $request->query('song', $request->query('title', ''));
        $timestamps = filter_var($request->query('timestamps', false), FILTER_VALIDATE_BOOLEAN);
        $word = filter_var($request->query('word', false), FILTER_VALIDATE_BOOLEAN);

        if ($artist === '' || $title === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Artist and song title parameters are required.',
            ], 400);
        }

        $result = $this->aggregator->fetch($artist, $title, $timestamps, $word);

        return response()->json($result);
    }
}
