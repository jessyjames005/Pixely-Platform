<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
    app()->register(IntegrationHubServiceProvider::class);
});

test('integration hub client rejects non-existent connection', function () {
    $client = app(IntegrationHubClient::class);

    $request = new IntegrationRequest(
        correlationId: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
        connection: new ConnectionReference('non-existent', 'test'),
        action: new IntegrationAction('test')
    );

    $result = $client->dispatch($request);
    expect($result->isAccepted())->toBeFalse()
        ->and($result->getError()->code)->toBe('CONNECTION_NOT_FOUND');
});

test('integration hub client rejects inactive connection', function () {
    $connection = IntegrationConnection::create([
        'uuid' => 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33',
        'name' => 'Inactive API',
        'base_url' => 'https://api.example.com',
        'connector_type' => 'http_rest',
        'is_active' => false,
    ]);

    $client = app(IntegrationHubClient::class);

    $request = new IntegrationRequest(
        correlationId: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
        connection: new ConnectionReference($connection->uuid, 'Inactive API'),
        action: new IntegrationAction('test')
    );

    $result = $client->dispatch($request);
    expect($result->isAccepted())->toBeFalse()
        ->and($result->getError()->code)->toBe('CONNECTION_INACTIVE');
});
