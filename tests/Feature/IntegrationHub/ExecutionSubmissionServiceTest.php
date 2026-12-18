<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('successful submission creates execution and corresponding outbox message atomically', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'API Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $execution = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'customers.sync',
        'action_version' => '2.1',
        'payload' => ['customer_id' => 123],
        'idempotency_key' => 'idem-key-abc',
    ]);

    expect($execution)->toBeInstanceOf(IntegrationExecution::class);
    expect($execution->status)->toBe('pending');
    expect($execution->connection_uuid)->toBe($conn->uuid);
    expect($execution->action_name)->toBe('customers.sync');
    expect($execution->action_version)->toBe('2.1');
    expect($execution->payload)->toBe(['customer_id' => 123]);
    expect($execution->idempotency_key)->toBe('idem-key-abc');
    expect($execution->started_at)->toBeNull();
    expect($execution->completed_at)->toBeNull();

    // Verify corresponding outbox message exists and references execution
    $outbox = IntegrationOutboxMessage::query()->where('execution_uuid', $execution->uuid)->first();
    expect($outbox)->not->toBeNull();
    expect($outbox->status)->toBe('pending');
    expect($outbox->attempt_count)->toBe(0);
    expect($outbox->payload)->toEqual([
        'execution_uuid' => $execution->uuid,
        'connection_uuid' => $conn->uuid,
        'action_name' => 'customers.sync',
        'action_version' => '2.1',
    ]);
});

test('submission defaults action version to 1.0 when omitted', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'API Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $execution = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'orders.process',
    ]);

    expect($execution->action_version)->toBe('1.0');
    
    $outbox = IntegrationOutboxMessage::query()->where('execution_uuid', $execution->uuid)->first();
    expect($outbox->payload['action_version'])->toBe('1.0');
});

test('atomic rollback occurs if outbox creation fails or exception is thrown', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'API Connection',
        'base_url' => 'https://api.example.com',
    ]);

    // We can simulate an atomic failure by mocking the outbox repository to throw an exception
    $outboxRepoMock = Mockery::mock(\App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface::class);
    $outboxRepoMock->shouldReceive('create')->andThrow(new \RuntimeException('Outbox failure'));

    $executionRepo = app(\App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface::class);

    $service = new \App\Extensions\IntegrationHub\Services\ExecutionSubmissionService(
        $executionRepo,
        $outboxRepoMock
    );

    expect(fn () => $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
    ]))->toThrow(\RuntimeException::class);

    // Verify that NO execution and NO outbox message were committed
    expect(IntegrationExecution::query()->count())->toBe(0);
    expect(IntegrationOutboxMessage::query()->count())->toBe(0);
});

test('repeated submissions are not silently deduplicated and create distinct records', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'API Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $exec1 = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.data',
        'idempotency_key' => 'same-key',
    ]);

    $exec2 = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.data',
        'idempotency_key' => 'same-key',
    ]);

    expect($exec1->uuid)->not->toBe($exec2->uuid);
    expect(IntegrationExecution::query()->count())->toBe(2);
    expect(IntegrationOutboxMessage::query()->count())->toBe(2);
});

test('submission validation requires connection uuid and action name', function () {
    $service = app(ExecutionSubmissionServiceInterface::class);

    expect(fn () => $service->submit(['action_name' => 'test']))
        ->toThrow(\InvalidArgumentException::class);

    expect(fn () => $service->submit(['connection_uuid' => (string) Str::uuid()]))
        ->toThrow(\InvalidArgumentException::class);
});
