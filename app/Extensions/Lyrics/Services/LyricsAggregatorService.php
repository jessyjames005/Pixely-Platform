<?php

declare(strict_types=1);

namespace App\Extensions\Lyrics\Services;

use App\Core\Extensions\Configuration\ExtensionConfigurationRepositoryInterface;
use App\Extensions\Lyrics\LyricsExtension;
use App\Extensions\Lyrics\Models\Lyric;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fetches real lyrics from the currently implemented LRCLIB provider.
 */
final class LyricsAggregatorService
{
    private const PROVIDER = 'lrclib';

    private const MAX_RETRY_AFTER_SECONDS = 2;

    public function __construct(
        private readonly ExtensionConfigurationRepositoryInterface $configRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function fetch(
        string $artist,
        string $title,
        bool $timestamps = false,
        bool $word = false,
        bool $translate = false,
        bool $romanize = false,
        string $language = 'en',
        bool $public = false,
    ): array {
        unset($word, $language);

        $allowedProviders = $public
            ? $this->publicProviderAllowlist()
            : array_values(array_unique([self::PROVIDER, ...$this->publicProviderAllowlist()]));

        if ($public && $allowedProviders === []) {
            return $this->unavailable('NO_PUBLIC_LYRICS_PROVIDER_APPROVED');
        }

        /** @var ?Lyric $cached */
        $cached = Lyric::query()
            ->where('artist', $artist)
            ->where('title', $title)
            ->whereIn('source', $allowedProviders)
            ->first();

        if ($cached !== null && in_array($cached->source, $allowedProviders, true)) {
            $data = [
                'source' => $cached->source,
                'artist' => $cached->artist,
                'title' => $cached->title,
                'hasTimestamps' => $cached->has_timestamps,
                'sync_level' => $cached->sync_level,
                'lyrics' => $cached->lyrics,
                'timed_lyrics' => $cached->timed_lyrics ?? [],
            ];
        } else {
            $result = $this->fetchFromProviders($allowedProviders, $artist, $title, $timestamps);
            if ($result['status'] !== 'success') {
                return $result;
            }

            $data = $result['data'];
            Lyric::updateOrCreate(
                ['artist' => $artist, 'title' => $title, 'source' => $data['source']],
                [
                    'has_timestamps' => $data['hasTimestamps'],
                    'sync_level' => $data['sync_level'],
                    'lyrics' => $data['lyrics'],
                    'timed_lyrics' => $data['timed_lyrics'],
                ]
            );
        }

        $result = [
            'status' => 'success',
            'data' => $data,
        ];

        // Never represent requested-but-unimplemented enhancements as real lyrics.
        $unsupported = [];
        if ($translate) {
            $unsupported[] = 'translation';
        }
        if ($romanize) {
            $unsupported[] = 'romanization';
        }
        if ($unsupported !== []) {
            $result['unsupported_features'] = $unsupported;
        }

        return $result;
    }

    /**
     * @param list<string> $providers
     *
     * @return array<string, mixed>
     */
    private function fetchFromProviders(array $providers, string $artist, string $title, bool $timestamps): array
    {
        $first = null;
        if (in_array(self::PROVIDER, $providers, true)) {
            $first = $this->fetchFromLrclib($artist, $title, $timestamps);
            if ($first['status'] === 'success') {
                return $first;
            }
        }

        foreach (array_intersect(FallbackLyricsProviders::NAMES, $providers) as $provider) {
            $found = app(FallbackLyricsProviders::class)->find($provider, $artist, $title);
            if ($found === null) {
                continue;
            }
            $timed = $found['synced'] !== '' ? $this->parseTimedLyrics($found['synced']) : [];

            return ['status' => 'success', 'data' => [
                'source' => $provider,
                'artist' => $artist,
                'title' => $title,
                'hasTimestamps' => $timed !== [],
                'sync_level' => $timed !== [] ? 'line' : 'plain',
                'lyrics' => $found['lyrics'],
                'timed_lyrics' => $timestamps ? $timed : [],
            ]];
        }

        return $first ?? ['status' => 'no_match', 'data' => null];
    }

    /**
     * Search LRCLIB for real song suggestions.
     *
     * @return array<string, mixed>
     */
    public function suggest(string $query, int $limit = 5, bool $public = false): array
    {
        if ($public && ! in_array(self::PROVIDER, $this->publicProviderAllowlist(), true)) {
            return $this->unavailable('NO_PUBLIC_LYRICS_PROVIDER_APPROVED');
        }

        $limit = max(0, min($limit, 20));
        if ($limit === 0) {
            return ['status' => 'success', 'data' => []];
        }

        $response = $this->requestLrclib('https://lrclib.net/api/search', ['q' => $query]);
        if (! $response instanceof Response) {
            return $this->unavailable('LYRICS_PROVIDER_UNAVAILABLE');
        }
        if ($response->status() === 404) {
            return ['status' => 'no_match', 'data' => []];
        }
        if (! $response->successful()) {
            return $this->unavailable('LYRICS_PROVIDER_UNAVAILABLE');
        }

        $results = $response->json();
        if (! is_array($results)) {
            return $this->unavailable('LYRICS_PROVIDER_UNAVAILABLE');
        }

        $suggestions = [];
        foreach (array_filter($results, 'is_array') as $item) {
            $artist = $item['artistName'] ?? null;
            $title = $item['trackName'] ?? null;
            if (! is_string($artist) || $artist === '' || ! is_string($title) || $title === '') {
                continue;
            }

            $suggestions[] = [
                'artist' => $artist,
                'title' => $title,
                'album' => is_string($item['albumName'] ?? null) ? $item['albumName'] : null,
                'duration' => is_numeric($item['duration'] ?? null) ? $item['duration'] : null,
            ];
        }

        return [
            'status' => 'success',
            'data' => array_slice($suggestions, 0, $limit),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchFromLrclib(string $artist, string $title, bool $timestamps): array
    {
        $response = $this->requestLrclib('https://lrclib.net/api/get', [
            'artist_name' => $artist,
            'track_name' => $title,
        ]);
        if (! $response instanceof Response) {
            return $this->unavailable('LYRICS_PROVIDER_UNAVAILABLE');
        }
        if ($response->status() === 404) {
            return ['status' => 'no_match', 'data' => null];
        }
        if (! $response->successful()) {
            return $this->unavailable('LYRICS_PROVIDER_UNAVAILABLE');
        }

        $json = $response->json();
        if (! is_array($json) || ! array_key_exists('plainLyrics', $json)) {
            return $this->unavailable('LYRICS_PROVIDER_UNAVAILABLE');
        }

        $syncedLyrics = is_string($json['syncedLyrics'] ?? null) ? $json['syncedLyrics'] : '';
        $plainLyrics = $json['plainLyrics'];
        if ($plainLyrics === null || (is_string($plainLyrics) && trim($plainLyrics) === '')) {
            if ($syncedLyrics === '') {
                return ['status' => 'no_match', 'data' => null];
            }

            $plainLyrics = trim((string) preg_replace(
                '/\[\d{2}:\d{2}(?:\.\d{1,3})?\]/',
                '',
                $syncedLyrics,
            ));
        }
        if (! is_string($plainLyrics)) {
            return $this->unavailable('LYRICS_PROVIDER_UNAVAILABLE');
        }

        $hasTimed = $syncedLyrics !== '';

        return [
            'status' => 'success',
            'data' => [
                'source' => self::PROVIDER,
                'artist' => $artist,
                'title' => $title,
                'hasTimestamps' => $hasTimed,
                'sync_level' => $hasTimed ? 'line' : 'plain',
                'lyrics' => $plainLyrics,
                'timed_lyrics' => $timestamps && $hasTimed ? $this->parseTimedLyrics($syncedLyrics) : [],
            ],
        ];
    }

    /**
     * Make a bounded request and retry once only when the server's Retry-After
     * fits within our small retry budget.
     */
    private function requestLrclib(string $url, array $query): ?Response
    {
        try {
            $response = $this->lrclibRequest($url, $query);

            if (in_array($response->status(), [429, 503], true)) {
                $retryAfter = $this->retryAfterSeconds($response->header('Retry-After'));
                if ($retryAfter !== null && $retryAfter <= self::MAX_RETRY_AFTER_SECONDS) {
                    Log::warning('Lyrics provider requested a bounded retry.', [
                        'provider' => self::PROVIDER,
                        'operation' => $this->providerOperation($url),
                        'status' => $response->status(),
                        'retry_after_seconds' => $retryAfter,
                    ]);
                    if ($retryAfter > 0) {
                        usleep($retryAfter * 1_000_000);
                    }

                    $response = $this->lrclibRequest($url, $query);
                }
            }

            if (! $response->successful() && $response->status() !== 404) {
                Log::warning('Lyrics provider request returned a non-success status.', [
                    'provider' => self::PROVIDER,
                    'operation' => $this->providerOperation($url),
                    'status' => $response->status(),
                ]);
            }

            return $response;
        } catch (ConnectionException $exception) {
            Log::warning('Lyrics provider connection failed.', [
                'provider' => self::PROVIDER,
                'operation' => $this->providerOperation($url),
                'exception' => $exception::class,
            ]);

            return null;
        }
    }

    /**
     * @param array<string, mixed> $query
     */
    private function lrclibRequest(string $url, array $query): Response
    {
        $userAgent = trim((string) config(
            'services.lrclib.user_agent',
            'Pixely Platform lyrics integration/1.0',
        ));
        if ($userAgent === '') {
            $userAgent = 'Pixely Platform lyrics integration/1.0';
        }

        return Http::acceptJson()
            ->withUserAgent($userAgent)
            ->connectTimeout(2)
            ->timeout(5)
            ->get($url, $query);
    }

    private function retryAfterSeconds(?string $header): ?int
    {
        if ($header === null || $header === '') {
            return null;
        }
        if (ctype_digit($header)) {
            return (int) $header;
        }

        $retryAt = strtotime($header);

        return $retryAt === false ? null : max(0, $retryAt - time());
    }

    private function providerOperation(string $url): string
    {
        return basename((string) parse_url($url, PHP_URL_PATH));
    }

    /**
     * @return array<int, array{id:string, text:string, start_time:float, end_time:?float}>
     */
    private function parseTimedLyrics(string $lyrics): array
    {
        $timedLines = [];
        foreach (explode("\n", $lyrics) as $index => $line) {
            if (! preg_match('/^\[(\d{2}):(\d{2})(?:\.(\d{1,3}))?\](.*)$/', trim($line), $matches)) {
                continue;
            }

            $fraction = str_pad((string) $matches[3], 3, '0');
            $start = ((int) $matches[1] * 60) + (int) $matches[2] + ((int) $fraction / 1000);
            $timedLines[] = [
                'id' => 'lrc_' . $index,
                'text' => $matches[4],
                'start_time' => $start,
                'end_time' => null,
            ];
        }

        foreach ($timedLines as $index => &$line) {
            if (isset($timedLines[$index + 1])) {
                $line['end_time'] = $timedLines[$index + 1]['start_time'];
            }
        }
        unset($line);

        return $timedLines;
    }

    public function translationEnabled(): bool
    {
        $defaults = (new LyricsExtension())->defaultConfiguration();

        return (bool) array_replace($defaults, $this->configRepository->load('lyrics'))['enable_ai_translation'];
    }

    /**
     * @return list<string>
     */
    private function publicProviderAllowlist(): array
    {
        $defaults = (new LyricsExtension())->defaultConfiguration();
        $configuration = array_replace($defaults, $this->configRepository->load('lyrics'));
        $providers = $configuration['public_provider_allowlist'] ?? [];
        if (! is_array($providers)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            $providers,
            static fn (mixed $provider): bool => is_string($provider)
                && in_array($provider, [self::PROVIDER, ...FallbackLyricsProviders::NAMES], true),
        )));
    }

    /**
     * @return array<string, mixed>
     */
    private function unavailable(string $code): array
    {
        return [
            'status' => 'unavailable',
            'code' => $code,
            'provider' => self::PROVIDER,
        ];
    }
}
