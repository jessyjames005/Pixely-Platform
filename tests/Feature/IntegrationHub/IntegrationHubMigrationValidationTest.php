<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('idempotency keys are scoped per connection', function () {
    $conn1 = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Connection 1',
        'base_url' => 'https://conn1.example.com',
    ]);

    $conn2 = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Connection 2',
        'base_url' => 'https://conn2.example.com',
    ]);

    $key = 'order-idempotency-123';

    // Insert same key for connection 1
    DB::table('integration_idempotency_keys')->insert([
        'connection_uuid' => $conn1->uuid,
        'key' => $key,
        'payload_hash' => 'hash1',
        'status' => 'completed',
        'expires_at' => now()->addHour(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Insert same key for connection 2 should succeed because scoped by connection_uuid
    DB::table('integration_idempotency_keys')->insert([
        'connection_uuid' => $conn2->uuid,
        'key' => $key,
        'payload_hash' => 'hash2',
        'status' => 'completed',
        'expires_at' => now()->addHour(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::table('integration_idempotency_keys')->where('key', $key)->count())->toBe(2);

    // Inserting duplicate key for connection 1 should throw unique constraint violation exception
    $this->expectException(\Illuminate\Database\QueryException::class);
    DB::table('integration_idempotency_keys')->insert([
        'connection_uuid' => $conn1->uuid,
        'key' => $key,
        'payload_hash' => 'hash3',
        'status' => 'completed',
        'expires_at' => now()->addHour(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
});

test('composite foreign key and execution deletion cascade correctly', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Test Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $execUuid = (string) Str::uuid();
    DB::table('integration_executions')->insert([
        'uuid' => $execUuid,
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => 'running',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('integration_execution_attempts')->insert([
        ['execution_uuid' => $execUuid, 'id' => 1, 'status' => 'failed', 'created_at' => now(), 'updated_at' => now()],
        ['execution_uuid' => $execUuid, 'id' => 2, 'status' => 'running', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('integration_execution_current_attempts')->insert([
        'execution_uuid' => $execUuid,
        'attempt_id' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::table('integration_execution_current_attempts')->count())->toBe(1);

    // Delete non-current attempt 1
    DB::table('integration_execution_attempts')
        ->where('execution_uuid', $execUuid)
        ->where('id', 1)
        ->delete();

    expect(DB::table('integration_execution_current_attempts')->count())->toBe(1);

    // Delete parent execution should cascade delete attempts and current attempt pointer
    DB::table('integration_executions')->where('uuid', $execUuid)->delete();

    expect(DB::table('integration_executions')->count())->toBe(0);
    expect(DB::table('integration_execution_attempts')->count())->toBe(0);
    expect(DB::table('integration_execution_current_attempts')->count())->toBe(0);
});

test('deleting current attempt cascades and deletes current attempt pointer', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Test Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $execUuid = (string) Str::uuid();
    DB::table('integration_executions')->insert([
        'uuid' => $execUuid,
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => 'running',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('integration_execution_attempts')->insert([
        ['execution_uuid' => $execUuid, 'id' => 1, 'status' => 'failed', 'created_at' => now(), 'updated_at' => now()],
        ['execution_uuid' => $execUuid, 'id' => 2, 'status' => 'running', 'created_at' => now(), 'updated_at' => now()],
    ]);

    // Scenario 1: Attempt 2 is current
    DB::table('integration_execution_current_attempts')->insert([
        'execution_uuid' => $execUuid,
        'attempt_id' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::table('integration_execution_current_attempts')->where('attempt_id', 2)->count())->toBe(1);

    // Delete current attempt 2
    DB::table('integration_execution_attempts')
        ->where('execution_uuid', $execUuid)
        ->where('id', 2)
        ->delete();

    // Verify current attempt pointer is automatically deleted via cascade, attempt 1 remains
    expect(DB::table('integration_execution_current_attempts')->count())->toBe(0);
    expect(DB::table('integration_execution_attempts')->where('id', 1)->count())->toBe(1);
    expect(DB::table('integration_executions')->where('uuid', $execUuid)->count())->toBe(1);

    // Scenario 2: Set attempt 1 as current, then delete attempt 1
    DB::table('integration_execution_current_attempts')->insert([
        'execution_uuid' => $execUuid,
        'attempt_id' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::table('integration_execution_current_attempts')->where('attempt_id', 1)->count())->toBe(1);

    // Delete current attempt 1
    DB::table('integration_execution_attempts')
        ->where('execution_uuid', $execUuid)
        ->where('id', 1)
        ->delete();

    // Verify current attempt pointer is automatically deleted via cascade
    expect(DB::table('integration_execution_current_attempts')->count())->toBe(0);
    expect(DB::table('integration_executions')->where('uuid', $execUuid)->count())->toBe(1);
});
