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
use Illuminate\Support\Facades\Log;
use Throwable;
use App\Extensions\Lyrics\Services\LyricsTranslator;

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
        return $this->fetchResponse($request, false);
    }

    /**
     * Get public lyrics, subject to the configured provider allowlist.
     */
    public function publicIndex(Request $request): JsonResponse
    {
        return $this->fetchResponse($request, true);
    }

    /**
     * Get lyrics for an artist and track.
     */
    private function fetchResponse(Request $request, bool $public): JsonResponse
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
            $language,
            $public,
        );

        return $this->lyricsResponse($result);
    }

    /** Translates the public lyrics of a song; arbitrary text is never accepted. */
    public function publicTranslation(Request $request, LyricsTranslator $translator): JsonResponse
    {
        $data = $request->validate([
            'artist' => ['required', 'string', 'max:200'],
            'song' => ['required', 'string', 'max:200'],
            'language' => ['required', 'in:' . implode(',', array_keys(LyricsTranslator::LANGUAGES))],
        ]);

        if (! $this->aggregator->translationEnabled() || ! $translator->available()) {
            return response()->json(['code' => 'translation_not_configured'], 503);
        }

        $result = $this->aggregator->fetch($data['artist'], $data['song'], public: true);
        if ($result['status'] !== 'success') {
            return $this->lyricsResponse($result);
        }

        try {
            $text = $translator->translate($result['data']['lyrics'], $data['language']);
        } catch (Throwable $exception) {
            Log::warning('Lyrics translation failed.', ['exception' => $exception::class]);

            return response()->json(['code' => 'translation_unavailable'], 503);
        }

        return response()->json(['status' => 'success', 'data' => ['lyrics' => $text]]);
    }

    /**
     * Get song suggestions.
     */
    public function suggestion(Request $request): JsonResponse
    {
        return $this->suggestionResponse($request, false);
    }

    /**
     * Get public song suggestions, subject to the configured provider allowlist.
     */
    public function publicSuggestion(Request $request): JsonResponse
    {
        return $this->suggestionResponse($request, true);
    }

    /**
     * Search for song suggestions.
     */
    private function suggestionResponse(Request $request, bool $public): JsonResponse
    {
        $query = (string) $request->query('q', '');
        $limit = (int) $request->query('limit', 5);

        if ($query === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Query parameter q is required.',
            ], 400);
        }

        $result = $this->aggregator->suggest($query, $limit, $public);

        if ($result['status'] === 'unavailable') {
            return $this->unavailableResponse($result);
        }

        return response()->json($result);
    }

    /**
     * Check if lyrics are available.
     */
    public function available(Request $request): JsonResponse
    {
        return $this->availabilityResponse($request, false);
    }

    /**
     * Check public lyric availability without disclosing unapproved content.
     */
    public function publicAvailable(Request $request): JsonResponse
    {
        return $this->availabilityResponse($request, true);
    }

    /**
     * Check whether lyrics are available for the requested song.
     */
    private function availabilityResponse(Request $request, bool $public): JsonResponse
    {
        $artist = (string) $request->query('artist', '');
        $title = (string) $request->query('song', $request->query('title', ''));

        if ($artist === '' || $title === '') {
            return response()->json(['available' => false]);
        }

        $result = $this->aggregator->fetch($artist, $title, public: $public);
        if ($result['status'] === 'unavailable') {
            return $this->unavailableResponse($result);
        }

        return response()->json(['available' => $result['status'] === 'success']);
    }

    /**
     * Preserve the successful lyrics payload and give no-match a distinct outcome.
     *
     * @param array<string, mixed> $result
     */
    private function lyricsResponse(array $result): JsonResponse
    {
        if ($result['status'] === 'unavailable') {
            return $this->unavailableResponse($result);
        }

        return response()->json($result);
    }

    /**
     * @param array<string, mixed> $result
     */
    private function unavailableResponse(array $result): JsonResponse
    {
        $code = (string) ($result['code'] ?? 'LYRICS_PROVIDER_UNAVAILABLE');
        $message = $code === 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED'
            ? 'No lyrics provider is enabled for public display.'
            : 'The lyrics provider is temporarily unavailable.';

        return response()->json([
            'status' => 'error',
            'code' => $code,
            'message' => $message,
            'details' => ['provider' => $result['provider'] ?? null],
        ], $code === 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED' ? 403 : 503);
    }
}
