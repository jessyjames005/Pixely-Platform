<?php

declare(strict_types=1);

use App\Extensions\IntegrationHub\Connectors\HttpRestConnector;
use App\Extensions\IntegrationHub\Security\SsrfProtector;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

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
