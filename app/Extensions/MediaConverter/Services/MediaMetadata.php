<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Services;

/**
 * Turns yt-dlp info (or an uploaded file name) into safe display data and a download file name.
 */
final class MediaMetadata
{
    private const FALLBACK_NAME = 'pixely-converted';

    /**
     * Extract title, artist, thumbnail and the "Artist - Title" file name from yt-dlp's JSON.
     *
     * Music tracks (artist + track present) are named "Artist - Track"; any other video keeps
     * its video title, which usually already contains the artist.
     *
     * @param  array<string, mixed>  $info
     * @return array{title: ?string, artist: ?string, thumbnail_url: ?string, download_name: ?string}
     */
    public static function fromYtDlp(array $info): array
    {
        $videoTitle = self::clean($info['title'] ?? null, 300);
        $track = self::clean($info['track'] ?? null, 300);

        $artist = self::clean($info['artist'] ?? null, 200);
        if ($artist === null && isset($info['artists']) && is_array($info['artists'])) {
            $names = array_filter(array_map(
                static fn (mixed $name): ?string => self::clean($name, 100),
                $info['artists'],
            ));
            $artist = $names === [] ? null : self::clean(implode(', ', $names), 200);
        }

        $channel = self::clean($info['channel'] ?? $info['uploader'] ?? null, 200);
        if ($channel !== null) {
            // YouTube Music auto-generated channels are named "<Artist> - Topic".
            $channel = self::clean(preg_replace('/\s+-\s+Topic$/iu', '', $channel), 200);
        }

        $fileBase = ($artist !== null && $track !== null)
            ? $artist . ' - ' . $track
            : $videoTitle;

        return [
            'title' => $track ?? $videoTitle,
            'artist' => $artist ?? $channel,
            'thumbnail_url' => self::httpsUrl($info['thumbnail'] ?? null),
            'download_name' => self::sanitizeFilename($fileBase),
        ];
    }

    /**
     * Build a file name stem that is safe on every OS and inside a Content-Disposition header.
     */
    public static function sanitizeFilename(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        $name = mb_scrub($name);
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
        $name = str_replace(['/', '\\'], '-', $name);
        $name = (string) preg_replace('/[:*?"<>|%]/u', '', $name);
        $name = (string) preg_replace('/\s+/u', ' ', $name);
        $name = trim($name, " .\t");
        $name = trim(mb_substr($name, 0, 150), " .\t");

        return $name === '' ? null : $name;
    }

    /**
     * Name used when no metadata could be found.
     */
    public static function fallbackName(): string
    {
        return self::FALLBACK_NAME;
    }

    /**
     * Normalise free text coming from a remote source.
     */
    public static function clean(mixed $value, int $max = 200): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = mb_scrub($value);
        $value = (string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value);
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    /**
     * Keep only well-formed HTTPS image URLs.
     */
    private static function httpsUrl(mixed $value): ?string
    {
        if (! is_string($value) || strlen($value) > 2048 || ! str_starts_with($value, 'https://')) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_URL) !== false ? $value : null;
    }
}
