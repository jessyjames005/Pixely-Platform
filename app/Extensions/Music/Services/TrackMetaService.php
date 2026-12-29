<?php

declare(strict_types=1);

namespace App\Extensions\Music\Services;

use App\Extensions\Music\Models\TrackMeta;
use Illuminate\Support\Facades\Cache;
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

    /**
     * Searches YouTube and returns clean, ready-to-play results (title, artist,
     * duration, year, song/video kind) in relevance order.
     *
     * The YouTube search call costs a lot of quota, so every query is cached for
     * a few hours and only successful, non-empty answers are kept.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query, int $limit = 25): array
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query) ?? $query);
        $query = mb_substr($query, 0, 100);

        if ($query === '') {
            return [];
        }

        $key = 'music:search:v1:'.md5(mb_strtolower($query)).':'.$limit;
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $ids = $this->youtube->searchVideoIds($query, $limit);
        $metas = $this->resolve($ids);
        $results = [];

        foreach ($ids as $id) {
            if (! isset($metas[$id])) {
                continue;
            }

            $meta = $metas[$id];
            $results[] = [
                'id' => $id,
                'title' => $meta->title,
                'artist' => ['name' => $meta->artist ?? ''],
                'artwork_url' => $meta->artwork_url,
                'source_type' => 'youtube',
                'youtube_video_id' => $id,
                'duration_ms' => $meta->duration_ms,
                'release_year' => $meta->release_year,
                'year_source' => $meta->year_source,
                // Rows resolved before the kind existed are classified from what we stored.
                'kind' => $meta->kind ?? TrackKindClassifier::classify(null, $meta->duration_ms, $meta->title, false),
            ];
        }

        if ($results !== []) {
            // Searches cost API quota; the video behind a title rarely changes.
            Cache::put($key, $results, now()->addDays(7));
        }

        return $results;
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
            $durationMs = isset($video['contentDetails']['duration'])
                ? self::parseIsoDuration((string) $video['contentDetails']['duration'])
                : null;

            $created[(string) $id] = TrackMeta::query()->updateOrCreate(
                ['youtube_video_id' => (string) $id],
                [
                    'title' => mb_substr($parsed['title'], 0, 255),
                    'artist' => $parsed['artist'] !== null ? mb_substr($parsed['artist'], 0, 255) : null,
                    'duration_ms' => $durationMs,
                    'kind' => TrackKindClassifier::classify(
                        isset($snippet['categoryId']) ? (string) $snippet['categoryId'] : null,
                        $durationMs,
                        $parsed['title'],
                        $this->parser->isTopicChannel($channel),
                    ),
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
