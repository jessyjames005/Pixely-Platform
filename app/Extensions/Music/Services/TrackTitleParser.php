<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

/**
 * Turns a raw YouTube title and channel name into a clean "artist" and "title".
 *
 * YouTube titles are marketing strings ("Artist - Song (Official Video)") and
 * channel names carry suffixes ("ArtistVEVO", "Artist - Topic"). Favorites,
 * playlists and the player all deserve the clean version.
 */
final class TrackTitleParser
{
    /** Words that mark a bracketed or trailing segment as promotional noise. */
    private const NOISE = 'official|officiel|officielle|oficial|video|vid[eé]o|clip|audio|lyrics?|lyric|visuali[sz]er|paroles|letra|hd|hq|4k|mv|m\/v';

    /** A segment that is also musical information is kept even when it matches the noise words. */
    private const KEEP = 'feat|ft\.?|with|avec|remix|live|version|edit|remaster(?:ed)?|acoustic|acoustique|instrumental|radio';

    /**
     * @return array{title: string, artist: string|null}
     */
    public function parse(string $rawTitle, ?string $channel = null): array
    {
        $title = $this->normalizeSpaces(html_entity_decode($rawTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $artistFromChannel = $this->cleanChannel($channel);

        $title = $this->stripBracketedNoise($title);
        $title = $this->stripTrailingNoise($title);

        // "Artist - Title": the part before the first dash is the artist.
        if (preg_match('/^(.+?)\s+[-–—]\s+(.+)$/u', $title, $parts) === 1) {
            $artist = $this->trimQuotes($parts[1]);
            $song = $this->trimQuotes($parts[2]);

            if ($artist !== '' && $song !== '') {
                return ['title' => $song, 'artist' => $artist];
            }
        }

        return ['title' => $this->trimQuotes($title) ?: $this->normalizeSpaces($rawTitle), 'artist' => $artistFromChannel];
    }

    /**
     * "ArtistVEVO" -> "Artist", "Artist - Topic" -> "Artist".
     */
    public function cleanChannel(?string $channel): ?string
    {
        if ($channel === null) {
            return null;
        }

        $name = $this->normalizeSpaces(html_entity_decode($channel, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $name = preg_replace('/\s*-\s*Topic$/iu', '', $name) ?? $name;
        $name = preg_replace('/\s*VEVO$/u', '', $name) ?? $name;
        $name = preg_replace('/\s*(?:Official|Officiel)$/iu', '', $name) ?? $name;

        $name = trim($name);

        return $name === '' ? null : $name;
    }

    public function isTopicChannel(?string $channel): bool
    {
        return $channel !== null && preg_match('/\s-\sTopic$/iu', trim($channel)) === 1;
    }

    private function stripBracketedNoise(string $title): string
    {
        $cleaned = preg_replace_callback(
            '/\s*[\(\[]([^\)\]]*)[\)\]]/u',
            fn (array $match): string => $this->isNoise($match[1]) ? '' : $match[0],
            $title,
        );

        return $this->normalizeSpaces($cleaned ?? $title);
    }

    private function stripTrailingNoise(string $title): string
    {
        $cleaned = preg_replace_callback(
            '/\s+[|\-–—]\s+([^|\-–—]+)$/u',
            fn (array $match): string => $this->isNoise($match[1]) ? '' : $match[0],
            $title,
        );

        return $this->normalizeSpaces($cleaned ?? $title);
    }

    private function isNoise(string $segment): bool
    {
        $segment = trim($segment);

        if ($segment === '') {
            return false;
        }

        return preg_match('/\b(?:' . self::NOISE . ')\b/iu', $segment) === 1
            && preg_match('/\b(?:' . self::KEEP . ')\b/iu', $segment) !== 1;
    }

    private function trimQuotes(string $value): string
    {
        return trim($value, " \t\n\r\0\x0B\"“”«»");
    }

    private function normalizeSpaces(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }
}
