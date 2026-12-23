<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Services;

/**
 * Pure helpers that read progress information from the output of the external
 * tools (yt-dlp, ffmpeg). Kept separate so they can be tested without running
 * any binary.
 */
final class ProgressParser
{
    /** Prefix of the custom yt-dlp progress template (see YtDlpCommand). */
    public const YT_DLP_PREFIX = 'PXPROG:';

    /**
     * "PXPROG:1500:3000:NA" (downloaded:total:estimate) -> 0.5.
     *
     * Returns null for a line that is not a progress line or whose size is unknown.
     */
    public static function ytDlpFraction(string $line): ?float
    {
        $line = trim($line);

        if (! str_starts_with($line, self::YT_DLP_PREFIX)) {
            return null;
        }

        $parts = explode(':', substr($line, strlen(self::YT_DLP_PREFIX)));
        $downloaded = self::number($parts[0] ?? null);
        $total = self::number($parts[1] ?? null) ?? self::number($parts[2] ?? null);

        if ($downloaded === null || $total === null || $total <= 0) {
            return null;
        }

        return min(max($downloaded / $total, 0.0), 1.0);
    }

    /**
     * ffmpeg "-progress pipe:1" lines: "out_time_us=12345678" -> microseconds.
     * (older builds print "out_time_ms", which also holds microseconds).
     */
    public static function ffmpegMicroseconds(string $line): ?int
    {
        if (preg_match('/^out_time_(?:us|ms)=(\d+)$/', trim($line), $match) !== 1) {
            return null;
        }

        return (int) $match[1];
    }

    /**
     * "  Duration: 00:03:21.45, start: ..." in the `ffmpeg -i` banner -> seconds.
     */
    public static function durationSeconds(string $ffmpegBanner): ?float
    {
        if (preg_match('/Duration:\s*(\d+):(\d{2}):(\d{2}(?:\.\d+)?)/', $ffmpegBanner, $m) !== 1) {
            return null;
        }

        $seconds = ((int) $m[1]) * 3600 + ((int) $m[2]) * 60 + (float) $m[3];

        return $seconds > 0 ? $seconds : null;
    }

    private static function number(?string $value): ?float
    {
        return $value !== null && is_numeric($value) ? (float) $value : null;
    }
}
