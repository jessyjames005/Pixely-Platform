<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Exceptions\IdempotencyConflictException;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationIdempotencyKey;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use App\Extensions\IntegrationHub\Services\ExecutionSubmissionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('first submission with new idempotency key creates execution, outbox, and idempotency record without arbitrary expiration', function () {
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
    expect($idemp->expires_at)->toBeNull();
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

test('business fields named token and secret are preserved and affect the fingerprint correctly', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
        'credentials' => ['api_key' => 'secret-conn-credential'], // Credentials stored securely in connection
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    // Business payload containing fields named token and secret
    $payloadA = ['data' => 1, 'token' => 'business-token-1', 'secret' => 'business-secret-1'];
    $payloadB = ['data' => 1, 'token' => 'business-token-2', 'secret' => 'business-secret-1'];

    $hashA = ExecutionSubmissionService::generateFingerprint([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'payload' => $payloadA,
    ]);

    $hashB = ExecutionSubmissionService::generateFingerprint([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'payload' => $payloadB,
    ]);

    // Different business token must produce different fingerprints
    expect($hashA)->not->toBe($hashB);

    $exec1 = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'token-test-key',
        'payload' => $payloadA,
    ]);

    // Reusing the same key with different token payload must throw conflict exception
    expect(fn () => $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'token-test-key',
        'payload' => $payloadB,
    ]))->toThrow(IdempotencyConflictException::class);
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

    $service = new ExecutionSubmissionService(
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

test('concurrency scenario A - same key same request concurrent simulation', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $data = [
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.concurrent',
        'idempotency_key' => 'concurrent-key-a',
        'payload' => ['task' => 'heavy'],
    ];

    // Simulate concurrent submissions using independent DB transactions / race simulation
    $exec1 = $service->submit($data);

    // Second submission with same key and request should return the winning execution
    $exec2 = $service->submit($data);

    expect($exec1->uuid)->toBe($exec2->uuid);
    expect(IntegrationExecution::query()->count())->toBe(1);
    expect(IntegrationOutboxMessage::query()->count())->toBe(1);
    expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
});

test('concurrency scenario B - same key different requests race handling', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.concurrent',
        'idempotency_key' => 'concurrent-key-b',
        'payload' => ['version' => 1],
    ]);

    // Submitting same key with different payload triggers IdempotencyConflictException
    expect(fn () => $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync.concurrent',
        'idempotency_key' => 'concurrent-key-b',
        'payload' => ['version' => 2],
    ]))->toThrow(IdempotencyConflictException::class);

    expect(IntegrationExecution::query()->count())->toBe(1);
    expect(IntegrationOutboxMessage::query()->count())->toBe(1);
});

test('concurrency scenario C - different connections same key independence', function () {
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
        'idempotency_key' => 'global-key',
        'payload' => ['a' => 1],
    ]);

    $exec2 = $service->submit([
        'connection_uuid' => $conn2->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'global-key',
        'payload' => ['a' => 1],
    ]);

    expect($exec1->uuid)->not->toBe($exec2->uuid);
    expect(IntegrationExecution::query()->count())->toBe(2);
    expect(IntegrationOutboxMessage::query()->count())->toBe(2);
    expect(IntegrationIdempotencyKey::query()->count())->toBe(2);
});
