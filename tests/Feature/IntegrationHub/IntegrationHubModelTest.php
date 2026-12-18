<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationExecutionAttempt;
use App\Extensions\IntegrationHub\Models\IntegrationExecutionCurrentAttempt;
use App\Extensions\IntegrationHub\Models\IntegrationIdempotencyKey;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('models load and configuration properties are correct', function () {
    $execution = new IntegrationExecution();
    expect($execution->getTable())->toBe('integration_executions');
    expect($execution->getKeyName())->toBe('uuid');
    expect($execution->getIncrementing())->toBeFalse();
    expect($execution->getKeyType())->toBe('string');

    $idempotency = new IntegrationIdempotencyKey();
    expect($idempotency->getTable())->toBe('integration_idempotency_keys');
    expect($idempotency->getKeyName())->toBe(['connection_uuid', 'key']);
    expect($idempotency->getIncrementing())->toBeFalse();

    $attempt = new IntegrationExecutionAttempt();
    expect($attempt->getTable())->toBe('integration_execution_attempts');
    expect($attempt->getKeyName())->toBe(['execution_uuid', 'id']);
    expect($attempt->getIncrementing())->toBeFalse();

    $currentAttempt = new IntegrationExecutionCurrentAttempt();
    expect($currentAttempt->getTable())->toBe('integration_execution_current_attempts');
    expect($currentAttempt->getKeyName())->toBe('execution_uuid');

    $outbox = new IntegrationOutboxMessage();
    expect($outbox->getTable())->toBe('integration_outbox_messages');
    expect($outbox->getKeyName())->toBe('uuid');
});

test('uuid persistence reload and json/datetime casts work correctly', function () {
    $connection = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Test Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $execUuid = (string) Str::uuid();
    $deadline = now()->addHour();
    $started = now();

    $execution = IntegrationExecution::create([
        'uuid' => $execUuid,
        'connection_uuid' => $connection->uuid,
        'action_name' => 'test.action',
        'action_version' => '1.0',
        'status' => 'running',
        'payload' => ['foo' => 'bar'],
        'result' => ['success' => true],
        'error' => null,
        'deadline_at' => $deadline,
        'started_at' => $started,
    ]);

    $reloaded = IntegrationExecution::find($execUuid);
    expect($reloaded)->not->toBeNull();
    expect($reloaded->uuid)->toBe($execUuid);
    expect($reloaded->payload)->toBe(['foo' => 'bar']);
    expect($reloaded->result)->toBe(['success' => true]);
    expect($reloaded->deadline_at)->toBeInstanceOf(\Carbon\Carbon::class);
    expect($reloaded->started_at)->toBeInstanceOf(\Carbon\Carbon::class);
});

test('all declared relationships resolve correctly', function () {
    $connection = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $execUuid = (string) Str::uuid();
    $execution = IntegrationExecution::create([
        'uuid' => $execUuid,
        'connection_uuid' => $connection->uuid,
        'action_name' => 'action.sync',
        'status' => 'running',
    ]);

    // Connection -> Executions
    expect($connection->executions)->toHaveCount(1);
    expect($connection->executions->first()->uuid)->toBe($execUuid);

    // Execution -> Connection
    expect($execution->connection->uuid)->toBe($connection->uuid);

    // Attempt
    $attempt = IntegrationExecutionAttempt::create([
        'execution_uuid' => $execUuid,
        'id' => 1,
        'status' => 'running',
    ]);

    expect($execution->attempts)->toHaveCount(1);
    expect($attempt->execution->uuid)->toBe($execUuid);

    // Current Attempt
    $current = IntegrationExecutionCurrentAttempt::create([
        'execution_uuid' => $execUuid,
        'attempt_id' => 1,
    ]);

    expect($execution->currentAttempt->attempt_id)->toBe(1);
    expect($current->execution->uuid)->toBe($execUuid);
    expect($current->attempt->id)->toBe(1);

    // Outbox Message
    $outbox = IntegrationOutboxMessage::create([
        'uuid' => (string) Str::uuid(),
        'execution_uuid' => $execUuid,
        'status' => 'pending',
        'available_at' => now(),
    ]);

    expect($execution->outboxMessages)->toHaveCount(1);
    expect($outbox->execution->uuid)->toBe($execUuid);

    // Idempotency Key
    $idempotency = IntegrationIdempotencyKey::create([
        'connection_uuid' => $connection->uuid,
        'key' => 'idemp-1',
        'execution_uuid' => $execUuid,
        'payload_hash' => 'hash123',
        'status' => 'completed',
        'expires_at' => now()->addDay(),
    ]);

    expect($execution->idempotencyKeys)->toHaveCount(1);
    expect($idempotency->connection->uuid)->toBe($connection->uuid);
    expect($idempotency->execution->uuid)->toBe($execUuid);
});

test('multiple executions can have attempts with the same local id', function () {
    $connection = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $exec1 = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $connection->uuid,
        'action_name' => 'action.1',
        'status' => 'running',
    ]);

    $exec2 = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $connection->uuid,
        'action_name' => 'action.2',
        'status' => 'running',
    ]);

    // Both executions have attempt id 1 (local auto-increment per execution)
    $att1 = IntegrationExecutionAttempt::create([
        'execution_uuid' => $exec1->uuid,
        'id' => 1,
        'status' => 'failed',
    ]);

    $att2 = IntegrationExecutionAttempt::create([
        'execution_uuid' => $exec2->uuid,
        'id' => 1,
        'status' => 'running',
    ]);

    expect($att1->execution_uuid)->toBe($exec1->uuid);
    expect($att1->id)->toBe(1);
    expect($att2->execution_uuid)->toBe($exec2->uuid);
    expect($att2->id)->toBe(1);
    expect($exec1->attempts)->toHaveCount(1);
    expect($exec2->attempts)->toHaveCount(1);
});

test('missing current attempt pointer is handled gracefully', function () {
    $connection = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $execution = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $connection->uuid,
        'action_name' => 'action.sync',
        'status' => 'running',
    ]);

    expect($execution->currentAttempt)->toBeNull();
});

test('deletion and switching of current attempt pointer work correctly', function () {
    $connection = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Connection',
        'base_url' => 'https://api.example.com',
    ]);

    $execUuid = (string) Str::uuid();
    $execution = IntegrationExecution::create([
        'uuid' => $execUuid,
        'connection_uuid' => $connection->uuid,
        'action_name' => 'action.sync',
        'status' => 'running',
    ]);

    IntegrationExecutionAttempt::create([
        'execution_uuid' => $execUuid,
        'id' => 1,
        'status' => 'failed',
    ]);

    IntegrationExecutionAttempt::create([
        'execution_uuid' => $execUuid,
        'id' => 2,
        'status' => 'running',
    ]);

    // Set attempt 1 as current
    $current = IntegrationExecutionCurrentAttempt::create([
        'execution_uuid' => $execUuid,
        'attempt_id' => 1,
    ]);

    expect($execution->refresh()->currentAttempt->attempt_id)->toBe(1);
    expect($execution->currentAttempt->attempt->id)->toBe(1);

    // Switch current attempt pointer to attempt 2
    $current->update(['attempt_id' => 2]);
    expect($execution->refresh()->currentAttempt->attempt_id)->toBe(2);
    expect($execution->currentAttempt->attempt->id)->toBe(2);

    // Delete current attempt 2
    IntegrationExecutionAttempt::where('execution_uuid', $execUuid)->where('id', 2)->delete();

    // Verify current attempt pointer was cleaned up via database cascade
    expect($execution->refresh()->currentAttempt)->toBeNull();
});
