<?php

declare(strict_types=1);

use App\Core\IntegrationHub\DelegatingIntegrationHubClient;
use App\Core\IntegrationHub\IntegrationHubLifecycleManager;
use App\Core\IntegrationHub\NullIntegrationHubClient;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\ExecutionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAvailability;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDispatchResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

beforeEach(function (): void {
    if (app()->bound(IntegrationHubLifecycleManager::class)) {
        app(IntegrationHubLifecycleManager::class)->deactivate();
    }
});

test('singleton proxy registration and null object by default', function () {
    $client = app(IntegrationHubClientInterface::class);
    expect($client)->toBeInstanceOf(DelegatingIntegrationHubClient::class);

    $request = new IntegrationRequest(
        correlationId: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
        connection: new ConnectionReference('conn-1', 'test'),
        action: new IntegrationAction('test.action')
    );

    $result = $client->dispatch($request);
    expect($result->isAccepted())->toBeFalse();
    expect($client->availability()->available)->toBeFalse();
});

test('null object to concrete client switch and back', function () {
    $delegating = new DelegatingIntegrationHubClient();
    $lifecycleManager = new IntegrationHubLifecycleManager($delegating);

    expect($delegating->isConcreteActive())->toBeFalse();

    $concrete = new class implements IntegrationHubClientInterface {
        public function dispatch(IntegrationRequest $request): IntegrationDispatchResult
        {
            return IntegrationDispatchResult::accepted(
                new ExecutionReference('exec-99', $request->correlationId)
            );
        }

        public function availability(): IntegrationAvailability
        {
            return IntegrationAvailability::available();
        }
    };

    $lifecycleManager->activate($concrete);
    expect($delegating->isConcreteActive())->toBeTrue();
    expect($lifecycleManager->isEnabled())->toBeTrue();
    expect($delegating->availability()->available)->toBeTrue();

    $request = new IntegrationRequest(
        correlationId: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
        connection: new ConnectionReference('conn-1', 'test'),
        action: new IntegrationAction('test.action')
    );

    $res1 = $delegating->dispatch($request);
    expect($res1->isAccepted())->toBeTrue();
    expect($res1->getExecutionReference()->executionId)->toBe('exec-99');

    $lifecycleManager->deactivate();
    expect($delegating->isConcreteActive())->toBeFalse();
    expect($lifecycleManager->isEnabled())->toBeFalse();

    $res2 = $delegating->dispatch($request);
    expect($res2->isAccepted())->toBeFalse();
});

test('preservation of references and draining ongoing calls', function () {
    $delegating = new DelegatingIntegrationHubClient();
    $lifecycleManager = new IntegrationHubLifecycleManager($delegating);

    $concrete = new class implements IntegrationHubClientInterface {
        public function dispatch(IntegrationRequest $request): IntegrationDispatchResult
        {
            usleep(10000);
            return IntegrationDispatchResult::accepted(
                new ExecutionReference('exec-active', $request->correlationId)
            );
        }

        public function availability(): IntegrationAvailability
        {
            return IntegrationAvailability::available();
        }
    };

    $lifecycleManager->activate($concrete);
    expect($delegating->getConcreteClient())->toBe($concrete);

    $lifecycleManager->deactivate();
    expect($delegating->getActiveCallsCount())->toBe(0);
});

test('core functions without integration hub', function () {
    $manager = app(IntegrationHubLifecycleManager::class);
    expect($manager)->not->toBeNull();
    expect($manager->isEnabled())->toBeFalse();
});
