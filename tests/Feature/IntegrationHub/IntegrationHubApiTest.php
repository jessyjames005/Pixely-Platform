<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const HUB_UUID = 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22';

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
    app()->register(IntegrationHubServiceProvider::class);

    $this->connection = IntegrationConnection::create([
        'uuid' => HUB_UUID,
        'name' => 'Test API',
        'base_url' => 'https://api.example.com/v1',
        'connector_type' => 'http_rest',
        'credentials' => ['type' => 'bearer', 'token' => 'secret'],
        'is_active' => true,
    ]);
});

function hubUrl(string $path = ''): string
{
    return '/api/v1/integration-hub/connections' . $path;
}

function hubUser(string ...$abilities): App\Models\User
{
    return userWithPermissions(array_map(
        fn (string $ability): string => "integration-hub.connections.{$ability}",
        $abilities,
    ));
}

/** Every route with the permission it requires. */
dataset('hub routes', [
    'index' => ['getJson', '', 'view'],
    'show' => ['getJson', '/' . HUB_UUID, 'view'],
    'store' => ['postJson', '', 'manage'],
    'update' => ['putJson', '/' . HUB_UUID, 'manage'],
    'test' => ['postJson', '/' . HUB_UUID . '/test', 'manage'],
    'destroy' => ['deleteJson', '/' . HUB_UUID, 'delete'],
]);

test('guests are rejected', function (string $method, string $path): void {
    $this->{$method}(hubUrl($path))->assertUnauthorized();
})->with('hub routes');

test('users without the required permission are forbidden', function (string $method, string $path, string $required): void {
    // Holding every other permission must not be enough.
    $others = array_values(array_diff(['view', 'manage', 'delete'], [$required]));

    $this->actingAs(hubUser(...$others))->{$method}(hubUrl($path))->assertForbidden();

    expect(IntegrationConnection::count())->toBe(1);
})->with('hub routes');

test('viewers list connections without credentials', function (): void {
    $this->actingAs(hubUser('view'))->getJson(hubUrl())
        ->assertOk()
        ->assertJsonFragment(['name' => 'Test API'])
        ->assertDontSee('secret');
});

test('changing the destination requires new credentials', function (string $url): void {
    $this->actingAs(hubUser('manage'))->putJson(hubUrl('/' . HUB_UUID), ['base_url' => $url])
        ->assertUnprocessable()
        ->assertSee('destination of this connection has changed');

    expect($this->connection->refresh()->base_url)->toBe('https://api.example.com/v1');
})->with(['https://attacker.example.net/v1', 'http://api.example.com/v1', 'https://api.example.com:8443/v1']);

test('a path change on the same origin keeps the credentials', function (): void {
    $this->actingAs(hubUser('manage'))->putJson(hubUrl('/' . HUB_UUID), ['base_url' => 'https://api.example.com:443/v2'])
        ->assertOk();

    expect($this->connection->refresh()->credentials['token'])->toBe('secret');
});

test('a new destination is accepted with new or cleared credentials', function (mixed $credentials): void {
    $this->actingAs(hubUser('manage'))
        ->putJson(hubUrl('/' . HUB_UUID), ['base_url' => 'https://other.example.net', 'credentials' => $credentials])
        ->assertOk();

    expect($this->connection->refresh()->credentials['token'] ?? null)->not->toBe('secret');
})->with([null, [['type' => 'bearer', 'token' => 'new']]]);
