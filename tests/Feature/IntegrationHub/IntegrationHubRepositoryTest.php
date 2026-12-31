<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationIdempotencyKeyRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionCurrentAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('execution repository creates, finds, updates and deletes executions', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);

    $repo = app(IntegrationExecutionRepositoryInterface::class);
    $uuid = (string) Str::uuid();

    $exec = $repo->create([
        'uuid' => $uuid,
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => 'running',
    ]);

    expect($exec)->not->toBeNull();
    expect($repo->findByUuid($uuid)->uuid)->toBe($uuid);

    $updated = $repo->update($exec, ['status' => 'completed']);
    expect($updated->status)->toBe('completed');

    $repo->delete($updated);
    expect($repo->findByUuid($uuid))->toBeNull();
});

test('idempotency key repository handles connection scoping and composite keys', function () {
    $conn1 = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 1',
        'base_url' => 'https://api1.example.com',
    ]);
    $conn2 = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn 2',
        'base_url' => 'https://api2.example.com',
    ]);

    $repo = app(IntegrationIdempotencyKeyRepositoryInterface::class);
    $keyStr = 'order-key-777';

    $idemp1 = $repo->create([
        'connection_uuid' => $conn1->uuid,
        'key' => $keyStr,
        'payload_hash' => 'hash1',
        'status' => 'completed',
        'expires_at' => now()->addHour(),
    ]);

    // Same key string on conn2 should succeed (connection scoping)
    $idemp2 = $repo->create([
        'connection_uuid' => $conn2->uuid,
        'key' => $keyStr,
        'payload_hash' => 'hash2',
        'status' => 'completed',
        'expires_at' => now()->addHour(),
    ]);

    expect($repo->findByConnectionAndKey($conn1->uuid, $keyStr)->payload_hash)->toBe('hash1');
    expect($repo->findByConnectionAndKey($conn2->uuid, $keyStr)->payload_hash)->toBe('hash2');

    // Update via composite key
    $updated = $repo->update($idemp1, ['status' => 'failed']);
    expect($updated->status)->toBe('failed');

    // Delete composite key
    $repo->delete($idemp2);
    expect($repo->findByConnectionAndKey($conn2->uuid, $keyStr))->toBeNull();
    expect($repo->findByConnectionAndKey($conn1->uuid, $keyStr))->not->toBeNull();
});

test('attempt repository handles attempt isolation and composite keys', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);

    $exec1Uuid = (string) Str::uuid();
    $exec2Uuid = (string) Str::uuid();

    DB::table('integration_executions')->insert([
        ['uuid' => $exec1Uuid, 'connection_uuid' => $conn->uuid, 'action_name' => 'a1', 'status' => 'running', 'created_at' => now(), 'updated_at' => now()],
        ['uuid' => $exec2Uuid, 'connection_uuid' => $conn->uuid, 'action_name' => 'a2', 'status' => 'running', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $repo = app(IntegrationExecutionAttemptRepositoryInterface::class);

    $att1 = $repo->create([
        'execution_uuid' => $exec1Uuid,
        'id' => 1,
        'status' => 'running',
    ]);

    $att2 = $repo->create([
        'execution_uuid' => $exec2Uuid,
        'id' => 1,
        'status' => 'running',
    ]);

    expect($repo->findByExecutionAndId($exec1Uuid, 1)->execution_uuid)->toBe($exec1Uuid);
    expect($repo->getByExecutionUuid($exec1Uuid))->toHaveCount(1);

    $updated = $repo->update($att1, ['status' => 'completed']);
    expect($updated->status)->toBe('completed');

    $repo->delete($att2);
    expect($repo->findByExecutionAndId($exec2Uuid, 1))->toBeNull();
    expect($repo->findByExecutionAndId($exec1Uuid, 1))->not->toBeNull();
});

test('current attempt repository upserts and deletes pointer correctly', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);
    $execUuid = (string) Str::uuid();

    DB::table('integration_executions')->insert([
        'uuid' => $execUuid,
        'connection_uuid' => $conn->uuid,
        'action_name' => 'a1',
        'status' => 'running',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('integration_execution_attempts')->insert([
        ['execution_uuid' => $execUuid, 'id' => 1, 'status' => 'running', 'created_at' => now(), 'updated_at' => now()],
        ['execution_uuid' => $execUuid, 'id' => 2, 'status' => 'running', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $repo = app(IntegrationExecutionCurrentAttemptRepositoryInterface::class);

    expect($repo->findByExecutionUuid($execUuid))->toBeNull();

    $repo->upsert([
        'execution_uuid' => $execUuid,
        'attempt_id' => 1,
    ]);

    expect($repo->findByExecutionUuid($execUuid)->attempt_id)->toBe(1);

    // Upsert update to attempt 2
    $repo->upsert([
        'execution_uuid' => $execUuid,
        'attempt_id' => 2,
    ]);

    expect($repo->findByExecutionUuid($execUuid)->attempt_id)->toBe(2);

    $repo->delete($execUuid);
    expect($repo->findByExecutionUuid($execUuid))->toBeNull();
});

test('outbox message repository persists and manages outbox messages', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);
    $execUuid = (string) Str::uuid();

    DB::table('integration_executions')->insert([
        'uuid' => $execUuid,
        'connection_uuid' => $conn->uuid,
        'action_name' => 'a1',
        'status' => 'running',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $repo = app(IntegrationOutboxMessageRepositoryInterface::class);
    $msgUuid = (string) Str::uuid();

    $msg = $repo->create([
        'uuid' => $msgUuid,
        'execution_uuid' => $execUuid,
        'status' => 'pending',
        'available_at' => now(),
        'payload' => ['event' => 'test'],
    ]);

    expect($repo->findByUuid($msgUuid)->payload)->toBe(['event' => 'test']);

    $updated = $repo->update($msg, ['status' => 'published']);
    expect($updated->status)->toBe('published');

    $repo->delete($updated);
    expect($repo->findByUuid($msgUuid))->toBeNull();
});

test('repositories support transaction commit and rollback behavior', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);

    $execRepo = app(IntegrationExecutionRepositoryInterface::class);
    $uuid = (string) Str::uuid();

    // Successful transaction
    DB::transaction(function () use ($execRepo, $uuid, $conn) {
        $execRepo->create([
            'uuid' => $uuid,
            'connection_uuid' => $conn->uuid,
            'action_name' => 'tx.action',
            'status' => 'running',
        ]);
    });

    expect($execRepo->findByUuid($uuid))->not->toBeNull();

    // Rollback transaction
    $uuid2 = (string) Str::uuid();
    try {
        DB::transaction(function () use ($execRepo, $uuid2, $conn) {
            $execRepo->create([
                'uuid' => $uuid2,
                'connection_uuid' => $conn->uuid,
                'action_name' => 'tx.rollback',
                'status' => 'running',
            ]);
            throw new \RuntimeException('Force rollback');
        });
    } catch (\RuntimeException $e) {
        // Expected
    }

    expect($execRepo->findByUuid($uuid2))->toBeNull();
});
