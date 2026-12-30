<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Core\IntegrationHub\IntegrationHubLifecycleManager;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use App\Extensions\IntegrationHub\Security\SsrfProtector;
use App\Extensions\IntegrationHub\Services\ConnectionResolver;
use App\Extensions\IntegrationHub\Services\IntegrationDownloadClient;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionResolverInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadRequest;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
    app()->register(IntegrationHubServiceProvider::class);
    Http::preventStrayRequests();
    $this->file = tempnam(sys_get_temp_dir(), 'dl');
});

afterEach(function (): void {
    @unlink($this->file);
});

function sdkConnection(array $attributes = []): IntegrationConnection
{
    return IntegrationConnection::create($attributes + [
        'uuid' => (string) Str::uuid(),
        'name' => 'C ' . Str::random(8),
        'base_url' => 'https://93.184.216.34',
        'connector_type' => 'http_rest',
        'is_active' => true,
    ]);
}

function sdkUser(string ...$abilities): App\Models\User
{
    return userWithPermissions(array_map(fn (string $a): string => "integration-hub.connections.{$a}", $abilities));
}

function sdkDownload(string $url, string $file, int $max = 100): Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadResult
{
    return app(IntegrationDownloadClient::class)->download(new IntegrationDownloadRequest($url, $file, $max));
}

test('extensions resolve an active connection by its key', function (): void {
    $connection = sdkConnection(['consumer_key' => 'tmdb']);
    sdkConnection(['consumer_key' => 'youtube', 'is_active' => false]);
    $resolver = app(ConnectionResolver::class);

    expect($resolver->resolve('tmdb')?->connectionId)->toBe($connection->uuid);
    expect($resolver->resolve('youtube'))->toBeNull();
    expect($resolver->resolve('unknown'))->toBeNull();
});

test('the public contracts follow the Hub lifecycle', function (): void {
    sdkConnection(['consumer_key' => 'tmdb']);
    $resolver = app(ConnectionResolverInterface::class);
    $downloader = app(IntegrationDownloadClientInterface::class);
    $manager = app(IntegrationHubLifecycleManager::class);
    $manager->deactivate();

    expect($resolver->resolve('tmdb'))->toBeNull();
    $refused = $downloader->download(new IntegrationDownloadRequest('https://93.184.216.34/f', $this->file, 10));
    expect($refused->error?->code)->toBe('INTEGRATION_HUB_UNAVAILABLE');

    $manager->activate(
        app(IntegrationHubClient::class),
        app(ConnectionResolver::class),
        app(IntegrationDownloadClient::class),
    );

    // The references injected before activation now work.
    expect($resolver->resolve('tmdb'))->not->toBeNull();
    $manager->deactivate();
});

test('private networks need an opt-in and never include loopback or metadata', function (string $ip, bool $allowed): void {
    $protector = new SsrfProtector();
    $host = str_contains($ip, ':') ? "[{$ip}]" : $ip;

    expect(fn () => $protector->validateAndResolve("https://{$ip}/"))->toThrow(InvalidArgumentException::class);

    $optedIn = fn () => $protector->validateAndResolve("https://{$host}/", true);
    $allowed
        ? expect($optedIn()['ip'])->not->toBeEmpty()
        : expect($optedIn)->toThrow(InvalidArgumentException::class);
})->with([
    ['10.1.2.3', true],
    ['172.16.0.9', true],
    ['192.168.1.10', true],
    ['127.0.0.1', false],
    ['169.254.169.254', false],
    ['100.64.0.1', false],
    ['224.0.0.1', false],
]);

test('only a flagged connection reaches a private address', function (bool $flag): void {
    Http::fake(['*' => Http::response(['ok' => true])]);
    $connection = sdkConnection(['base_url' => 'https://10.0.0.5', 'allow_private_network' => $flag]);

    $result = app(IntegrationHubClient::class)->dispatch(new IntegrationRequest(
        correlationId: (string) Str::uuid(),
        connection: new Pixely\SDK\IntegrationHub\Contracts\ConnectionReference($connection->uuid, 'http_rest'),
        action: new IntegrationAction('items'),
    ));

    expect($result->isAccepted())->toBe($flag);
})->with([true, false]);

test('a refused response exposes its status and body as metadata', function (): void {
    Http::fake(['*' => Http::response(['error' => ['message' => 'nope']], 404)]);
    $connection = sdkConnection();

    $result = app(IntegrationHubClient::class)->dispatch(new IntegrationRequest(
        correlationId: (string) Str::uuid(),
        connection: new Pixely\SDK\IntegrationHub\Contracts\ConnectionReference($connection->uuid, 'http_rest'),
        action: new IntegrationAction('items'),
    ));

    expect($result->getMetadata())->toBe(['status' => 404, 'body' => ['error' => ['message' => 'nope']]]);
});

test('a public file is streamed to disk', function (): void {
    Http::fake(['*' => Http::response('content')]);

    $result = sdkDownload('https://93.184.216.34/f', $this->file);

    expect($result->successful)->toBeTrue();
    expect($result->bytes)->toBe(7);
    expect(file_get_contents($this->file))->toBe('content');
});

test('a failed download leaves no file behind', function (int $status, string $body, string $code): void {
    Http::fake(['*' => Http::response($body, $status, ['Location' => 'http://127.0.0.1/'])]);

    $result = sdkDownload('https://93.184.216.34/f', $this->file, 5);

    expect($result->error?->code)->toBe($code);
    expect(is_file($this->file))->toBeFalse();
    Http::assertSentCount(1);
})->with([
    'redirect' => [302, '', 'HTTP_ERROR_302'],
    'not found' => [404, 'x', 'HTTP_ERROR_404'],
    'too large' => [200, 'far too long', 'DOWNLOAD_TOO_LARGE'],
]);

test('a private download URL is refused before any request', function (): void {
    Http::fake();

    expect(sdkDownload('https://192.168.1.1/f', $this->file)->error?->code)->toBe('SSRF_VALIDATION_FAILED');
    Http::assertNothingSent();
});

test('the private network flag requires its own permission', function (): void {
    $connection = sdkConnection();
    $url = "/api/v1/integration-hub/connections/{$connection->uuid}";

    $this->actingAs(sdkUser('manage'))->putJson($url, ['allow_private_network' => true])->assertForbidden();
    expect($connection->refresh()->allow_private_network)->toBeFalse();

    $this->actingAs(sdkUser('manage', 'private-network'))->putJson($url, ['allow_private_network' => true])->assertOk();
    expect($connection->refresh()->allow_private_network)->toBeTrue();

    $this->actingAs(sdkUser('manage'))->putJson($url, ['base_url' => 'https://93.184.216.35'])->assertOk();
    expect($connection->refresh()->allow_private_network)->toBeFalse();
});

test('consumer keys are unique and well formed', function (string $key): void {
    sdkConnection(['consumer_key' => 'tmdb']);

    $this->actingAs(sdkUser('manage'))->postJson('/api/v1/integration-hub/connections', [
        'name' => 'Other',
        'connector_type' => 'http_rest',
        'base_url' => 'https://api.example.com',
        'consumer_key' => $key,
    ])->assertUnprocessable();
})->with(['tmdb', 'Not Valid']);
