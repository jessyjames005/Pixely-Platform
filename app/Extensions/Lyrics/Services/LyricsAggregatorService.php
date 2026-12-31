<?php

declare(strict_types=1);

namespace App\Extensions\Lyrics\Services;

use App\Core\Extensions\Configuration\ExtensionConfigurationRepositoryInterface;
use App\Extensions\Lyrics\LyricsExtension;
use App\Extensions\Lyrics\Models\Lyric;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionResolverInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

/**
 * Fetches real lyrics from the currently implemented LRCLIB provider, through
 * the Integration Hub connection carrying the "lrclib" consumer key.
 */
final class LyricsAggregatorService
{
    private const PROVIDER = 'lrclib';

    private const MAX_RETRY_AFTER_SECONDS = 2;

    private const TIMEOUT_SECONDS = 5;

    public function __construct(
        private readonly ExtensionConfigurationRepositoryInterface $configRepository,
        private readonly IntegrationHubClientInterface $hub,
        private readonly ConnectionResolverInterface $connections,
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

        $allowedProviders = $public ? $this->publicProviderAllowlist() : [self::PROVIDER];

        if ($public && $allowedProviders === []) {
            return $this->unavailable('NO_PUBLIC_LYRICS_PROVIDER_APPROVED');
        }

        /** @var ?Lyric $cached */
        $cached = Lyric::query()
            ->where('artist', $artist)
            ->where('title', $title)
            ->where('source', self::PROVIDER)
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
            if (! in_array(self::PROVIDER, $allowedProviders, true)) {
                return $this->unavailable('NO_PUBLIC_LYRICS_PROVIDER_APPROVED');
            }

            $result = $this->fetchFromLrclib($artist, $title, $timestamps);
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

        $response = $this->requestLrclib('api/search', ['q' => $query]);
        if (isset($response['unavailable'])) {
            return $this->unavailable($response['unavailable']);
        }
        if ($response['status'] === 404) {
            return ['status' => 'no_match', 'data' => []];
        }

        $results = $response['body'];
        if ($response['status'] >= 300 || ! is_array($results)) {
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
        $response = $this->requestLrclib('api/get', [
            'artist_name' => $artist,
            'track_name' => $title,
        ]);
        if (isset($response['unavailable'])) {
            return $this->unavailable($response['unavailable']);
        }
        if ($response['status'] === 404) {
            return ['status' => 'no_match', 'data' => null];
        }

        $json = $response['body'];
        if ($response['status'] >= 300 || ! is_array($json) || ! array_key_exists('plainLyrics', $json)) {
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
     *
     * @param array<string, string> $query
     * @return array{status: int, body: mixed}|array{unavailable: string}
     */
    private function requestLrclib(string $path, array $query): array
    {
        $connection = $this->connections->resolve(self::PROVIDER);
        if ($connection === null) {
            Log::warning('Lyrics provider connection is not configured.', ['provider' => self::PROVIDER]);

            return ['unavailable' => 'LYRICS_PROVIDER_NOT_CONFIGURED'];
        }

        $response = $this->sendToLrclib($connection, $path, $query);

        $retryAfter = $response['retry_after'];
        if ($retryAfter !== null && $retryAfter <= self::MAX_RETRY_AFTER_SECONDS) {
            Log::warning('Lyrics provider requested a bounded retry.', [
                'provider' => self::PROVIDER,
                'operation' => basename($path),
                'status' => $response['status'],
                'retry_after_seconds' => $retryAfter,
            ]);
            usleep($retryAfter * 1_000_000);

            $response = $this->sendToLrclib($connection, $path, $query);
        }

        if ($response['status'] === null) {
            Log::warning('Lyrics provider connection failed.', [
                'provider' => self::PROVIDER,
                'operation' => basename($path),
                'code' => $response['code'],
            ]);

            return ['unavailable' => 'LYRICS_PROVIDER_UNAVAILABLE'];
        }

        if ($response['status'] >= 300 && $response['status'] !== 404) {
            Log::warning('Lyrics provider request returned a non-success status.', [
                'provider' => self::PROVIDER,
                'operation' => basename($path),
                'status' => $response['status'],
            ]);
        }

        return ['status' => $response['status'], 'body' => $response['body']];
    }

    /**
     * @param array<string, string> $query
     * @return array{status: ?int, body: mixed, retry_after: ?int, code: ?string}
     */
    private function sendToLrclib(ConnectionReference $connection, string $path, array $query): array
    {
        $userAgent = trim((string) config('services.lrclib.user_agent'));
        if ($userAgent === '') {
            $userAgent = 'Pixely Platform lyrics integration/1.0';
        }

        $result = $this->hub->dispatch(new IntegrationRequest(
            correlationId: (string) Str::uuid(),
            connection: $connection,
            action: new IntegrationAction(actionName: $path, parameters: [
                'query' => $query,
                'headers' => ['Accept' => 'application/json', 'User-Agent' => $userAgent],
                'timeout' => self::TIMEOUT_SECONDS,
            ]),
        ));

        // Accepted results describe the response in the reference, refused ones in the result.
        $metadata = $result->isAccepted()
            ? ($result->getExecutionReference()->metadata ?? [])
            : $result->getMetadata();

        return [
            'status' => $metadata['status'] ?? null,
            'body' => $metadata['body'] ?? null,
            'retry_after' => $metadata['retry_after'] ?? null,
            'code' => $result->getError()?->code,
        ];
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
            static fn (mixed $provider): bool => is_string($provider) && $provider === self::PROVIDER,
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
