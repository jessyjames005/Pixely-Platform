<?php

declare(strict_types=1);

use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\ExecutionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAvailability;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDispatchResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationError;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

test('sdk namespace autoloads correctly', function () {
    expect(class_exists(ConnectionReference::class))->toBeTrue();
    expect(class_exists(ExecutionReference::class))->toBeTrue();
    expect(class_exists(IntegrationAction::class))->toBeTrue();
    expect(class_exists(IntegrationError::class))->toBeTrue();
    expect(class_exists(IntegrationAvailability::class))->toBeTrue();
    expect(class_exists(IntegrationRequest::class))->toBeTrue();
    expect(class_exists(IntegrationDispatchResult::class))->toBeTrue();
});

test('sdk classes are independent of laravel', function () {
    $reflection = new ReflectionClass(IntegrationRequest::class);
    $namespaces = [
        'Illuminate\\',
        'Laravel\\',
    ];
    foreach ($reflection->getMethods() as $method) {
        foreach ($namespaces as $ns) {
            expect(str_starts_with($method->getReturnType()?->getName() ?? '', $ns))->toBeFalse();
        }
    }
    expect(true)->toBeTrue();
});

test('integration request validates correlation id uuid v4', function () {
    expect(fn () => new IntegrationRequest(
        correlationId: 'invalid-uuid',
        connection: new ConnectionReference('conn-1', 'test'),
        action: new IntegrationAction('test.action')
    ))->toThrow(InvalidArgumentException::class);

    $validUuid = 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11';
    $request = new IntegrationRequest(
        correlationId: $validUuid,
        connection: new ConnectionReference('conn-1', 'test'),
        action: new IntegrationAction('test.action')
    );
    expect($request->correlationId)->toBe($validUuid);
});

test('integration dispatch result enforces invariants', function () {
    $execRef = new ExecutionReference('exec-1', 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11');
    $error = new IntegrationError('ERR_CODE', 'Error message');

    // Accepted with error should fail
    expect(fn () => new IntegrationDispatchResult(true, $execRef, $error))->toThrow(InvalidArgumentException::class);

    // Accepted without execRef should fail
    expect(fn () => new IntegrationDispatchResult(true, null, null))->toThrow(InvalidArgumentException::class);

    // Refused without error should fail
    expect(fn () => new IntegrationDispatchResult(false, null, null))->toThrow(InvalidArgumentException::class);

    // Refused with execRef should fail
    expect(fn () => new IntegrationDispatchResult(false, $execRef, $error))->toThrow(InvalidArgumentException::class);

    // Valid accepted
    $accepted = IntegrationDispatchResult::accepted($execRef);
    expect($accepted->isAccepted())->toBeTrue()
        ->and($accepted->getExecutionReference())->toBe($execRef)
        ->and($accepted->getError())->toBeNull();

    // Valid refused
    $refused = IntegrationDispatchResult::refused($error);
    expect($refused->isAccepted())->toBeFalse()
        ->and($refused->getExecutionReference())->toBeNull()
        ->and($refused->getError())->toBe($error);
});
