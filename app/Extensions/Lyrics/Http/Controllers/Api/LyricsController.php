<?php

/**
 * Lyrics API controller.
 */

declare(strict_types=1);

namespace App\Extensions\Lyrics\Http\Controllers\Api;

use App\Extensions\Lyrics\Services\LyricsAggregatorService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Handles Lyrica-compatible lyrics aggregation, sync, translation, romanization, suggestions, and availability check.
 */
#[Group('Lyrics', weight: 10)]
final class LyricsController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly LyricsAggregatorService $aggregator,
    ) {
    }

    /**
     * Get lyrics for an artist and track.
     */
    public function index(Request $request): JsonResponse
    {
        $artist = (string) $request->query('artist', '');
        $title = (string) $request->query('song', $request->query('title', ''));
        $timestamps = filter_var($request->query('timestamps', false), FILTER_VALIDATE_BOOLEAN);
        $word = filter_var($request->query('word', false), FILTER_VALIDATE_BOOLEAN);
        $translate = filter_var($request->query('translate', false), FILTER_VALIDATE_BOOLEAN);
        $romanize = filter_var($request->query('romanize', false), FILTER_VALIDATE_BOOLEAN);
        $language = (string) $request->query('language', 'en');

        if ($artist === '' || $title === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Artist and song title parameters are required.',
            ], 400);
        }

        $result = $this->aggregator->fetch(
            $artist,
            $title,
            $timestamps,
            $word,
            $translate,
            $romanize,
            $language
        );

        return response()->json($result);
    }

    /**
     * Get song suggestions.
     */
    public function suggestion(Request $request): JsonResponse
    {
        $query = (string) $request->query('q', '');
        $limit = (int) $request->query('limit', 5);

        if ($query === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Query parameter q is required.',
            ], 400);
        }

        $suggestions = $this->aggregator->suggest($query, $limit);

        return response()->json([
            'status' => 'success',
            'data' => $suggestions,
        ]);
    }

    /**
     * Check if lyrics are available.
     */
    public function available(Request $request): JsonResponse
    {
        $artist = (string) $request->query('artist', '');
        $title = (string) $request->query('song', $request->query('title', ''));

        if ($artist === '' || $title === '') {
            return response()->json(['available' => false]);
        }

        $result = $this->aggregator->fetch($artist, $title);
        $available = ($result['data']['source'] ?? 'none') !== 'none';

        return response()->json(['available' => $available]);
    }
}
