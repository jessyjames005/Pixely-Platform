<?php

/**
 * Contract tests for public Lyrics provider outcomes and rights gating.
 */

declare(strict_types=1);

use App\Core\Extensions\Configuration\ExtensionConfigurationRepositoryInterface;
use App\Core\Extensions\Configuration\InMemoryExtensionConfigurationRepository;
use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Core\Extensions\Permissions\ExtensionPermissionSynchronizer;
use App\Core\IntegrationHub\IntegrationHubLifecycleManager;
use App\Extensions\IntegrationHub\Connectors\HttpRestConnector;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Services\ConnectionResolver;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use App\Extensions\IntegrationHub\Security\SsrfProtector;
use App\Extensions\Lyrics\LyricsExtension;
use App\Extensions\Lyrics\Models\Lyric;
use App\Extensions\Lyrics\Providers\LyricsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

beforeEach(function (): void {
    Http::preventStrayRequests();
    app()->register(LyricsServiceProvider::class);

    // Lyrics reaches LRCLIB through the Hub; the address check is faked to avoid DNS.
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
    app()->register(IntegrationHubServiceProvider::class);
    app()->instance(SsrfProtector::class, new class () extends SsrfProtector {
        public function validateAndResolve(string $url, bool $allowPrivateNetwork = false): array
        {
            return ['url' => $url, 'host' => 'lrclib.net', 'port' => 443, 'ip' => '93.184.216.34'];
        }
    });
    app()->forgetInstance(HttpRestConnector::class);
    app()->forgetInstance(IntegrationHubClient::class);
    app(IntegrationHubLifecycleManager::class)->activate(
        app(IntegrationHubClient::class),
        app(ConnectionResolver::class),
    );
    IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'LRCLIB',
        'base_url' => 'https://lrclib.net',
        'connector_type' => 'http_rest',
        'consumer_key' => 'lrclib',
        'is_active' => true,
    ]);

    if (! Schema::hasTable('lyrics_items')) {
        app(ExtensionMigrationRunner::class)->migrate('lyrics');
    }

    $configuration = new InMemoryExtensionConfigurationRepository();
    app()->instance(ExtensionConfigurationRepositoryInterface::class, $configuration);
    app(ExtensionPermissionSynchronizer::class)->sync(new LyricsExtension());
});

it('denies public Lyrics requests when no provider is allowlisted', function (): void {
    // Rights gating must happen before any provider request or cached-content response.
    Http::fake();

    $this->getJson('/api/v1/public/lyrics?artist=Coldplay&song=Yellow')
        ->assertForbidden()
        ->assertJsonPath('code', 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED');

    $this->getJson('/api/v1/public/lyrics/available?artist=Coldplay&song=Yellow')
        ->assertForbidden()
        ->assertJsonPath('code', 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED');

    $this->getJson('/api/v1/public/lyrics/suggestion?q=Yellow')
        ->assertForbidden()
        ->assertJsonPath('code', 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED');

    Http::assertNothingSent();
});

it('returns actual LRCLIB lyrics and identifies the application', function (): void {
    // This fake represents provider-supplied content rather than fabricated fallback data.
    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    config(['services.lrclib.user_agent' => 'Pixely Test lyrics integration/1.0']);
    Http::fake([
        'https://lrclib.net/api/get*' => Http::response([
            'plainLyrics' => 'Real provider lyrics',
            'syncedLyrics' => "[00:01.20]First line\n[00:03.5]Second line",
        ]),
    ]);

    $this->getJson('/api/v1/public/lyrics?artist=Example&song=Song&timestamps=true&translate=true&romanize=true')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data.source', 'lrclib')
        ->assertJsonPath('data.lyrics', 'Real provider lyrics')
        ->assertJsonPath('data.timed_lyrics.0.start_time', 1.2)
        ->assertJsonPath('unsupported_features.0', 'translation')
        ->assertJsonPath('unsupported_features.1', 'romanization')
        ->assertJsonMissingPath('data.translated_lyrics')
        ->assertJsonMissingPath('data.romanized_lyrics');

    Http::assertSent(fn ($request): bool => $request->hasHeader(
        'User-Agent',
        'Pixely Test lyrics integration/1.0',
    ));
});

it('does not use a cached lyric when artist or title contains SQL LIKE wildcards', function (): void {
    // Literal percent and underscore characters must never match another cached song.
    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);

    $cases = [
        ['request_artist' => 'Artist%', 'stored_artist' => 'Artist One', 'title' => 'Percent'],
        ['request_artist' => 'Band_Name', 'stored_artist' => 'Band Name', 'title' => 'Underscore'],
    ];
    foreach ($cases as $case) {
        Lyric::create([
            'artist' => $case['stored_artist'],
            'title' => $case['title'],
            'source' => 'lrclib',
            'has_timestamps' => false,
            'sync_level' => 'plain',
            'lyrics' => 'Wrong cached lyrics',
            'timed_lyrics' => [],
            'language' => 'en',
        ]);
    }

    Http::fake([
        'https://lrclib.net/api/get*' => Http::sequence()
            ->push(['plainLyrics' => 'Fetched literal percent'])
            ->push(['plainLyrics' => 'Fetched literal underscore']),
    ]);

    foreach ($cases as $index => $case) {
        $this->getJson('/api/v1/public/lyrics?' . http_build_query([
            'artist' => $case['request_artist'],
            'song' => $case['title'],
        ]))
            ->assertOk()
            ->assertJsonPath('data.artist', $case['request_artist'])
            ->assertJsonPath('data.lyrics', $index === 0
                ? 'Fetched literal percent'
                : 'Fetched literal underscore');
    }

    Http::assertSentCount(2);
});

it('distinguishes a provider no-match from provider unavailability', function (): void {
    // LRCLIB's 404 is a legitimate no-match; a server error is not.
    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    Http::fake([
        'https://lrclib.net/api/get*' => Http::sequence()
            ->push([], 404)
            ->push([], 503),
    ]);

    $this->getJson('/api/v1/public/lyrics?artist=Unknown&song=Unknown')
        ->assertOk()
        ->assertJsonPath('status', 'no_match')
        ->assertJsonPath('data', null);

    Log::shouldReceive('warning')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => $message === 'Lyrics provider request returned a non-success status.'
            && $context['provider'] === 'lrclib'
            && $context['operation'] === 'get'
            && $context['status'] === 503);
    $this->getJson('/api/v1/public/lyrics?artist=Unknown&song=Unknown')
        ->assertStatus(503)
        ->assertJsonPath('code', 'LYRICS_PROVIDER_UNAVAILABLE');
});

it('treats a provider response with null lyrics as a no-match', function (): void {
    // Instrumental tracks may be represented by LRCLIB with null lyric fields.
    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    Http::fake([
        'https://lrclib.net/api/get*' => Http::response([
            'plainLyrics' => null,
            'syncedLyrics' => null,
        ]),
    ]);

    $this->getJson('/api/v1/public/lyrics?artist=Instrumental&song=Track')
        ->assertOk()
        ->assertJsonPath('status', 'no_match')
        ->assertJsonPath('data', null);
});

it('logs provider connection failures with structured context', function (): void {
    // Connection failures are observable while their details remain out of the public response.
    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    Http::fake(['https://lrclib.net/api/get*' => Http::failedConnection()]);
    Log::shouldReceive('warning')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => $message === 'Lyrics provider connection failed.'
            && $context['provider'] === 'lrclib'
            && $context['operation'] === 'get'
            && $context['code'] === 'NETWORK_EXCEPTION');

    $this->getJson('/api/v1/public/lyrics?artist=Unavailable&song=Network')
        ->assertStatus(503)
        ->assertJsonPath('code', 'LYRICS_PROVIDER_UNAVAILABLE');
});

it('returns only real suggestions and reports search outages', function (): void {
    // Empty search results stay empty instead of being replaced with sample songs.
    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    Http::fake([
        'https://lrclib.net/api/search*' => Http::sequence()
            ->push([])
            ->push([], 503),
    ]);

    $this->getJson('/api/v1/public/lyrics/suggestion?q=No%20such%20song')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertExactJson(['status' => 'success', 'data' => []]);

    $this->getJson('/api/v1/public/lyrics/suggestion?q=Unavailable')
        ->assertStatus(503)
        ->assertJsonPath('code', 'LYRICS_PROVIDER_UNAVAILABLE');
});

it('returns no suggestions without requesting a provider for zero or negative limits', function (): void {
    // Non-positive limits consistently clamp to zero and do not trigger outbound requests.
    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    Http::fake();

    foreach ([0, -5] as $limit) {
        $this->getJson('/api/v1/public/lyrics/suggestion?' . http_build_query([
            'q' => 'Song',
            'limit' => $limit,
        ]))
            ->assertOk()
            ->assertExactJson(['status' => 'success', 'data' => []]);
    }

    Http::assertNothingSent();
});

it('retries once after a short LRCLIB Retry-After response', function (): void {
    // Retry-After zero makes this bounded retry deterministic and avoids sleeping in tests.
    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    Http::fake([
        'https://lrclib.net/api/get*' => Http::sequence()
            ->push([], 429, ['Retry-After' => '0'])
            ->push(['plainLyrics' => 'Retry succeeded']),
    ]);

    $this->getJson('/api/v1/public/lyrics?artist=Example&song=Retry')
        ->assertOk()
        ->assertJsonPath('data.lyrics', 'Retry succeeded');

    Http::assertSentCount(2);
});

it('serves cached lyrics but reports a missing connection for new ones', function (): void {
    /** @var \Tests\TestCase $this */

    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    IntegrationConnection::query()->delete();
    Lyric::create([
        'artist' => 'Cached', 'title' => 'Song', 'source' => 'lrclib', 'has_timestamps' => false,
        'sync_level' => 'plain', 'lyrics' => 'From cache', 'timed_lyrics' => [], 'language' => 'en',
    ]);
    Http::fake();

    $this->getJson('/api/v1/public/lyrics?artist=Cached&song=Song')
        ->assertOk()->assertJsonPath('data.lyrics', 'From cache');
    $this->getJson('/api/v1/public/lyrics?artist=New&song=Song')
        ->assertStatus(503)->assertJsonPath('code', 'LYRICS_PROVIDER_NOT_CONFIGURED');

    Http::assertNothingSent();
});

it('retries once within the Retry-After budget', function (): void {
    /** @var \Tests\TestCase $this */

    app(ExtensionConfigurationRepositoryInterface::class)->save('lyrics', [
        'public_provider_allowlist' => ['lrclib'],
    ]);
    Http::fake([
        'https://lrclib.net/api/get*' => Http::sequence()
            ->push('', 429, ['Retry-After' => '1'])
            ->push(['plainLyrics' => 'After retry']),
    ]);

    $this->getJson('/api/v1/public/lyrics?artist=Busy&song=Provider')
        ->assertOk()->assertJsonPath('data.lyrics', 'After retry');

    Http::assertSentCount(2);
});
