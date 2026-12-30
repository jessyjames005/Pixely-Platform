<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

/**
 * Tells a "song" (an audio-first music track) from any other "video"
 * (live sets, reactions, interviews, long mixes...), the way YouTube Music
 * separates "Songs" from "Videos" in its search results.
 */
final class TrackKindClassifier
{
    public const SONG = 'song';

    public const VIDEO = 'video';

    /** A song is a few minutes long: shorter is a teaser, longer is a mix or a set. */
    private const MIN_SECONDS = 60;

    private const MAX_SECONDS = 600;

    private const NOISE = 'live|concert|reaction|r[ée]action|react|interview|trailer|teaser|making of|behind the scenes|podcast|full album|compilation|mix|playlist|tutorial|cover|karaok[ée]|lesson';

    /**
     * @param  string|null  $categoryId  YouTube category ("10" is Music); null when unknown
     */
    public static function classify(?string $categoryId, ?int $durationMs, string $title, bool $topicChannel): string
    {
        // Auto-generated "Artist - Topic" channels only publish studio tracks.
        if ($topicChannel) {
            return self::SONG;
        }

        if ($categoryId !== null && $categoryId !== '10') {
            return self::VIDEO;
        }

        $seconds = $durationMs !== null ? intdiv($durationMs, 1000) : null;

        if ($seconds === null || $seconds < self::MIN_SECONDS || $seconds > self::MAX_SECONDS) {
            return self::VIDEO;
        }

        return preg_match('/\b(?:' . self::NOISE . ')\b/iu', $title) === 1 ? self::VIDEO : self::SONG;
    }
}
