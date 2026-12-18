<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Exceptions\IdempotencyConflictException;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationIdempotencyKey;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('first submission with new idempotency key creates execution, outbox, and idempotency record', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $execution = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.users',
        'idempotency_key' => 'key-001',
        'payload' => ['foo' => 'bar'],
    ]);

    expect($execution)->toBeInstanceOf(IntegrationExecution::class);
    expect(IntegrationExecution::query()->count())->toBe(1);
    expect(IntegrationOutboxMessage::query()->count())->toBe(1);

    $idemp = IntegrationIdempotencyKey::query()
        ->where('connection_uuid', $conn->uuid)
        ->where('key', 'key-001')
        ->first();

    expect($idemp)->not->toBeNull();
    expect($idemp->execution_uuid)->toBe($execution->uuid);
    expect($idemp->status)->toBe('processing');
});

test('repeated equivalent submission with same idempotency key returns existing execution without creating new records', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $exec1 = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.users',
        'idempotency_key' => 'key-002',
        'payload' => ['b' => 2, 'a' => 1],
    ]);

    $exec2 = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.users',
        'idempotency_key' => 'key-002',
        'payload' => ['a' => 1, 'b' => 2], // Different key ordering but equivalent payload
    ]);

    expect($exec1->uuid)->toBe($exec2->uuid);
    expect(IntegrationExecution::query()->count())->toBe(1);
    expect(IntegrationOutboxMessage::query()->count())->toBe(1);
    expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
});

test('reuse of same idempotency key with different request payload throws conflict exception', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.users',
        'idempotency_key' => 'key-003',
        'payload' => ['value' => 100],
    ]);

    expect(fn () => $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.users',
        'idempotency_key' => 'key-003',
        'payload' => ['value' => 200], // Different payload
    ]))->toThrow(IdempotencyConflictException::class);
});

test('same idempotency key across different connections is isolated', function () {
    $conn1 = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
    ]);

    $conn2 = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 2',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $exec1 = $service->submit([
        'connection_uuid' => $conn1->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'shared-key',
        'payload' => ['x' => 1],
    ]);

    $exec2 = $service->submit([
        'connection_uuid' => $conn2->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'shared-key',
        'payload' => ['x' => 1],
    ]);

    expect($exec1->uuid)->not->toBe($exec2->uuid);
    expect(IntegrationExecution::query()->count())->toBe(2);
});

test('secrets and credentials are excluded from payload normalization fingerprinting', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $exec1 = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'secret-test-key',
        'payload' => ['data' => 1, 'password' => 'secret123', 'secret' => 'xyz'],
    ]);

    $exec2 = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'secret-test-key',
        'payload' => ['data' => 1, 'password' => 'different-secret', 'secret' => 'abc'],
    ]);

    expect($exec1->uuid)->toBe($exec2->uuid);
});

test('atomic rollback occurs if execution or outbox creation fails with idempotency key', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
    ]);

    $outboxRepoMock = Mockery::mock(\App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface::class);
    $outboxRepoMock->shouldReceive('create')->andThrow(new \RuntimeException('Outbox failure'));

    $executionRepo = app(\App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface::class);

    $service = new \App\Extensions\IntegrationHub\Services\ExecutionSubmissionService(
        $executionRepo,
        $outboxRepoMock
    );

    expect(fn () => $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'rollback-key',
    ]))->toThrow(\RuntimeException::class);

    expect(IntegrationExecution::query()->count())->toBe(0);
    expect(IntegrationOutboxMessage::query()->count())->toBe(0);
    expect(IntegrationIdempotencyKey::query()->count())->toBe(0);
});
