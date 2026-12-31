<?php

declare(strict_types=1);

use App\Extensions\IntegrationHub\Connectors\HttpRestConnector;
use App\Extensions\IntegrationHub\Security\SsrfProtector;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

uses(Tests\TestCase::class);

test('http rest connector rejects private url via ssrf protector', function () {
    $protector = new SsrfProtector();
    $connector = new HttpRestConnector($protector);

    $request = new IntegrationRequest(
        correlationId: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
        connection: new ConnectionReference('conn-1', 'test'),
        action: new IntegrationAction('test')
    );

    $connection = [
        'base_url' => 'http://127.0.0.1',
        'config' => [],
        'credentials' => [],
    ];

    $result = $connector->dispatch($request, $connection);
    expect($result->isAccepted())->toBeFalse()
        ->and($result->getError()->code)->toBe('SSRF_VALIDATION_FAILED');
});

test('http rest connector injects api key into headers without query string leak', function () {
    $protector = new class extends SsrfProtector {
        public function validateAndResolve(string $url, bool $allowPrivateNetwork = false): array
        {
            return [
                'url' => $url,
                'host' => 'api.example.com',
                'port' => 443,
                'ip' => '93.184.216.34',
            ];
        }
    };

    $connector = new HttpRestConnector($protector);

    $request = new IntegrationRequest(
        correlationId: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
        connection: new ConnectionReference('conn-1', 'test'),
        action: new IntegrationAction('test', '1.0', [
            'method' => 'GET',
            'query' => ['param' => 'value'],
        ])
    );

    $connection = [
        'base_url' => 'https://api.example.com',
        'config' => ['timeout' => 5],
        'credentials' => [
            'type' => 'api_key',
            'header_name' => 'X-API-Key',
            'api_key' => 'secret-api-key-123',
        ],
    ];

    // Mock HTTP facade or test that dispatch handles request construction securely
    // Since Http facade makes real request or can be faked, let's fake Http
    Illuminate\Support\Facades\Http::fake([
        'api.example.com/*' => Illuminate\Support\Facades\Http::response(['status' => 'ok'], 200),
    ]);

    $result = $connector->dispatch($request, $connection);

    expect($result->isAccepted())->toBeTrue();

    Illuminate\Support\Facades\Http::assertSent(function ($request) {
        return $request->hasHeader('X-API-Key', 'secret-api-key-123')
            && !str_contains($request->url(), 'secret-api-key-123');
    });
});
