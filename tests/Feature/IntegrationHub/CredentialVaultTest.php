<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use App\Extensions\IntegrationHub\Vault\CredentialVault;
use App\Extensions\IntegrationHub\Vault\LocalKeyProvider;
use App\Extensions\IntegrationHub\Vault\TransitKeyProvider;
use App\Extensions\IntegrationHub\Vault\VaultException;
use App\Extensions\IntegrationHub\Vault\VaultFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
    app()->register(IntegrationHubServiceProvider::class);
    Http::preventStrayRequests();
});

function vaultConnection(array $credentials = ['type' => 'bearer', 'token' => 'top-secret']): IntegrationConnection
{
    return IntegrationConnection::create([
        // Credentials listed first on purpose: the model reorders them after the UUID.
        'credentials' => $credentials,
        'uuid' => (string) Str::uuid(),
        'name' => 'V ' . Str::random(8),
        'base_url' => 'https://93.184.216.34',
        'connector_type' => 'http_rest',
        'is_active' => true,
    ]);
}

function storedSecret(IntegrationConnection $connection): ?string
{
    return DB::table('integration_connections')->where('id', $connection->id)->value('credentials');
}

/** @return list<string> */
function auditTrail(IntegrationConnection $connection): array
{
    return DB::table('integration_credential_audits')
        ->where('connection_uuid', $connection->uuid)->orderBy('id')->pluck('action')->all();
}

function kek(): string
{
    return base64_encode(random_bytes(32));
}

function vaultSend(IntegrationConnection $connection): ?string
{
    return app(IntegrationHubClient::class)->dispatch(new IntegrationRequest(
        correlationId: (string) Str::uuid(),
        connection: new ConnectionReference($connection->uuid, 'http_rest'),
        action: new IntegrationAction('items'),
    ))->getError()?->code;
}

test('credentials are stored sealed and read back', function (): void {
    $connection = vaultConnection();

    expect(storedSecret($connection))->not->toContain('top-secret')->toContain('"provider":"local"');
    expect($connection->fresh()->credentials['token'])->toBe('top-secret');
});

test('each value has its own data key', function (): void {
    $first = json_decode(storedSecret(vaultConnection()), true);
    $second = json_decode(storedSecret(vaultConnection()), true);

    expect($first['key'])->not->toBe($second['key']);
    expect($first['data'])->not->toBe($second['data']);
});

test('a value copied to another connection cannot be decrypted', function (): void {
    $source = vaultConnection();
    $target = vaultConnection();
    DB::table('integration_connections')->where('id', $target->id)->update(['credentials' => storedSecret($source)]);

    expect(fn () => $target->fresh()->credentials)->toThrow(VaultException::class);
});

test('a wrong key or an altered value is rejected', function (): void {
    $vault = new CredentialVault(new LocalKeyProvider(kek()));
    $sealed = $vault->seal(['token' => 'x'], 'uuid');

    expect(fn () => (new CredentialVault(new LocalKeyProvider(kek())))->open($sealed, 'uuid'))
        ->toThrow(VaultException::class);

    $envelope = json_decode($sealed, true);
    $envelope['data'] = base64_encode(strrev((string) base64_decode($envelope['data'], true)));
    expect(fn () => $vault->open(json_encode($envelope), 'uuid'))->toThrow(VaultException::class);
});

test('an undecryptable secret refuses the dispatch without calling the provider', function (): void {
    Http::fake();
    $connection = vaultConnection();
    app()->instance(CredentialVault::class, new CredentialVault(new LocalKeyProvider(kek())));

    expect(vaultSend($connection))->toBe('CREDENTIALS_UNAVAILABLE');
    Http::assertNothingSent();
});

test('the local driver is refused in production unless allowed', function (): void {
    app()->instance('env', 'production');
    config(['integration-hub.vault.local.allow_in_production' => false]);

    expect(fn () => VaultFactory::make())->toThrow(VaultException::class, 'disabled in production');

    config(['integration-hub.vault.local.allow_in_production' => true]);
    expect(VaultFactory::make())->toBeInstanceOf(CredentialVault::class);
});

test('legacy secrets stay readable and can be migrated', function (): void {
    $connection = vaultConnection();
    DB::table('integration_connections')->where('id', $connection->id)
        ->update(['credentials' => Crypt::encryptString(json_encode(['token' => 'old']))]);

    expect($connection->fresh()->credentials)->toBe(['token' => 'old']);

    $this->artisan('integration-hub:vault', ['action' => 'migrate'])->assertExitCode(0);

    expect(CredentialVault::isEnvelope(storedSecret($connection)))->toBeTrue();
    expect($connection->fresh()->credentials)->toBe(['token' => 'old']);
    expect(auditTrail($connection))->toBe(['created', 'migrated']);
});

test('rewrap changes the wrapped key and keeps the data', function (): void {
    $connection = vaultConnection();
    $before = json_decode(storedSecret($connection), true);

    $this->artisan('integration-hub:vault', ['action' => 'rewrap'])->assertExitCode(0);

    $after = json_decode(storedSecret($connection), true);
    expect($after['key'])->not->toBe($before['key']);
    expect($after['data'])->toBe($before['data']);
    expect($connection->fresh()->credentials['token'])->toBe('top-secret');
});

test('rotation and revocation are recorded with their author', function (): void {
    $user = userWithPermissions(['integration-hub.connections.manage']);
    $connection = vaultConnection();
    $url = "/api/v1/integration-hub/connections/{$connection->uuid}";

    $this->actingAs($user)->putJson($url, ['credentials' => ['type' => 'bearer', 'token' => 'next']])->assertOk();
    expect($connection->fresh()->credentials_rotated_at)->not->toBeNull();

    // Revocation must work even when the old secret cannot be decrypted.
    app()->instance(CredentialVault::class, new CredentialVault(new LocalKeyProvider(kek())));
    $this->actingAs($user)->deleteJson("{$url}/credentials")->assertNoContent();

    expect(storedSecret($connection))->toBeNull();
    expect($connection->fresh()->credentials_revoked_at)->not->toBeNull();
    expect(auditTrail($connection))->toBe(['created', 'rotated', 'revoked']);
    $this->actingAs($user)->getJson("{$url}/credentials/audit")
        ->assertOk()
        ->assertSee($user->id)
        ->assertDontSee('next');
});

test('the credential endpoints require the manage permission', function (string $method, string $path): void {
    $connection = vaultConnection();
    $user = userWithPermissions(['integration-hub.connections.view']);

    $this->actingAs($user)
        ->{$method}("/api/v1/integration-hub/connections/{$connection->uuid}/{$path}")
        ->assertForbidden();
})->with([['deleteJson', 'credentials'], ['getJson', 'credentials/audit']]);

test('transit requires HTTPS for a remote server', function (): void {
    expect(fn () => new TransitKeyProvider(['address' => 'http://bao.example.com:8200']))
        ->toThrow(VaultException::class, 'HTTPS');
    expect(new TransitKeyProvider(['address' => 'http://127.0.0.1:8200']))->toBeInstanceOf(TransitKeyProvider::class);
});

test('transit seals through the secrets manager and hides its errors', function (): void {
    Http::fake([
        '*/encrypt/*' => fn (Request $request) => Http::response(['data' => ['ciphertext' => 'vault:v1:' . $request['plaintext']]]),
        '*/decrypt/*' => fn (Request $request) => Http::response(['data' => ['plaintext' => substr($request['ciphertext'], 9)]]),
        '*/rewrap/*' => Http::response(['errors' => ['secret detail']], 403),
    ]);
    $vault = new CredentialVault(new TransitKeyProvider(['address' => 'https://bao.example.com', 'token' => 't0k3n']));

    $sealed = $vault->seal(['token' => 'x'], 'uuid');

    expect($vault->open($sealed, 'uuid'))->toBe(['token' => 'x']);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Vault-Token', 't0k3n'));
    expect(fn () => $vault->rewrap($sealed))->toThrow(VaultException::class, 'HTTP 403');
});
