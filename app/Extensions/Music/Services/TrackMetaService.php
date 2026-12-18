<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use App\Extensions\Music\Models\TrackMeta;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Resolves and caches the display metadata of YouTube videos
 * (clean title and artist, duration, release year).
 *
 * The cache table is read first; only unknown videos cost a YouTube Data API
 * call (batched by 50). When the API is unreachable or unconfigured the
 * service degrades quietly: callers simply get fewer entries.
 */
final class TrackMetaService
{
    public const MAX_IDS = 50;

    public function __construct(
        private readonly YouTubeImportService $youtube,
        private readonly TrackTitleParser $parser,
    ) {
    }

    /**
     * @param  list<string>  $videoIds
     * @return array<string, TrackMeta> keyed by YouTube video id
     */
    public function resolve(array $videoIds): array
    {
        $videoIds = array_values(array_unique(array_filter($videoIds, [self::class, 'isVideoId'])));

        if ($videoIds === []) {
            return [];
        }

        /** @var array<string, TrackMeta> $known */
        $known = TrackMeta::query()
            ->whereIn('youtube_video_id', $videoIds)
            ->get()
            ->keyBy('youtube_video_id')
            ->all();

        $missing = array_values(array_diff($videoIds, array_keys($known)));

        if ($missing !== []) {
            foreach ($this->fetchFromYouTube($missing) as $id => $meta) {
                $known[$id] = $meta;
            }
        }

        return $known;
    }

    public static function isVideoId(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{6,32}$/', $value) === 1;
    }

    /**
     * ISO 8601 duration ("PT1H2M3S") to milliseconds.
     */
    public static function parseIsoDuration(string $iso): ?int
    {
        if (preg_match('/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $iso, $m) !== 1) {
            return null;
        }

        $seconds = ((int) ($m[1] ?? 0)) * 86400
            + ((int) ($m[2] ?? 0)) * 3600
            + ((int) ($m[3] ?? 0)) * 60
            + (int) ($m[4] ?? 0);

        return $seconds > 0 ? $seconds * 1000 : null;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, TrackMeta>
     */
    private function fetchFromYouTube(array $ids): array
    {
        try {
            $videos = $this->youtube->fetchVideos($ids);
        } catch (Throwable $exception) {
            Log::warning('Music track metadata could not be fetched from YouTube.', [
                'error' => $exception->getMessage(),
            ]);

            return [];
        }

        $created = [];

        foreach ($videos as $id => $video) {
            $snippet = is_array($video['snippet'] ?? null) ? $video['snippet'] : [];
            $channel = isset($snippet['channelTitle']) ? (string) $snippet['channelTitle'] : null;
            $parsed = $this->parser->parse((string) ($snippet['title'] ?? ''), $channel);

            if ($parsed['title'] === '') {
                continue;
            }

            $publishedYear = isset($snippet['publishedAt']) ? (int) substr((string) $snippet['publishedAt'], 0, 4) : 0;

            $created[(string) $id] = TrackMeta::query()->updateOrCreate(
                ['youtube_video_id' => (string) $id],
                [
                    'title' => mb_substr($parsed['title'], 0, 255),
                    'artist' => $parsed['artist'] !== null ? mb_substr($parsed['artist'], 0, 255) : null,
                    'duration_ms' => isset($video['contentDetails']['duration'])
                        ? self::parseIsoDuration((string) $video['contentDetails']['duration'])
                        : null,
                    'release_year' => $publishedYear >= 1900 ? $publishedYear : null,
                    'year_source' => $publishedYear >= 1900
                        ? ($this->parser->isTopicChannel($channel) ? TrackMeta::YEAR_RELEASE : TrackMeta::YEAR_UPLOAD)
                        : null,
                    'artwork_url' => $snippet['thumbnails']['medium']['url'] ?? $snippet['thumbnails']['default']['url'] ?? null,
                    'resolved_at' => now(),
                ],
            );
        }

        return $created;
    }
}
