<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
    Http::preventStrayRequests();
});

function hubConnection(string $uuid, string $ip): IntegrationConnection
{
    return IntegrationConnection::create([
        'uuid' => $uuid,
        'name' => $uuid,
        'base_url' => "https://{$ip}",
        'connector_type' => 'http_rest',
        'is_active' => true,
    ]);
}

function hubSend(string $connectionId): Pixely\SDK\IntegrationHub\Contracts\IntegrationDispatchResult
{
    return app(IntegrationHubClient::class)->dispatch(new IntegrationRequest(
        correlationId: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
        connection: new ConnectionReference($connectionId, 'http_rest'),
        action: new IntegrationAction('items'),
    ));
}

test('a uuid starting with a digit never resolves to the connection with that id', function (): void {
    $first = hubConnection('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a01', '93.184.216.34');
    $second = hubConnection(str_pad((string) $first->id, 8, 'a') . '-9c0b-4ef8-bb6d-6bb9bd380a02', '93.184.216.35');
    Http::fake(['*' => Http::response()]);

    hubSend($second->uuid);

    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://93.184.216.35/'));
});

test('redirects are not followed and the validated address is pinned', function (): void {
    hubConnection('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a03', '93.184.216.34');
    $options = [];
    Http::fake(function (Request $request, array $sent) use (&$options) {
        $options = $sent;

        return Http::response('', 302, ['Location' => 'http://169.254.169.254/latest']);
    });

    $result = hubSend('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a03');

    expect($result->getError()->code)->toBe('HTTP_ERROR_302');
    expect($options['allow_redirects'])->toBeFalse();
    expect($options['curl'][CURLOPT_RESOLVE])->toBe(['93.184.216.34:443:93.184.216.34']);
    Http::assertSentCount(1);
});
