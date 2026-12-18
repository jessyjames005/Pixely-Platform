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

test('models load and relationships resolve correctly', function () {
    $connection = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'API Connection',
        'base_url' => 'https://api.example.com',
        'connector_type' => 'http_rest',
        'is_active' => true,
    ]);

    $executionUuid = (string) Str::uuid();
    $execution = IntegrationExecution::create([
        'uuid' => $executionUuid,
        'connection_uuid' => $connection->uuid,
        'action_name' => 'users.sync',
        'action_version' => '1.0',
        'status' => 'running',
        'payload' => ['user_id' => 42],
        'result' => null,
        'error' => null,
        'started_at' => now(),
    ]);

    // Test execution -> connection relationship
    expect($execution->connection->uuid)->toBe($connection->uuid);

    // Create attempt
    $attempt = IntegrationExecutionAttempt::create([
        'execution_uuid' => $executionUuid,
        'id' => 1,
        'status' => 'running',
        'started_at' => now(),
        'result' => ['status' => 'ok'],
    ]);

    expect($attempt->execution->uuid)->toBe($executionUuid);
    expect($execution->attempts)->toHaveCount(1);
    expect($execution->attempts->first()->id)->toBe(1);
    expect($execution->attempts->first()->result)->toBe(['status' => 'ok']);

    // Create current attempt pointer
    $currentAttempt = IntegrationExecutionCurrentAttempt::create([
        'execution_uuid' => $executionUuid,
        'attempt_id' => 1,
    ]);

    expect($execution->currentAttempt->attempt_id)->toBe(1);
    expect($currentAttempt->execution->uuid)->toBe($executionUuid);
    expect($currentAttempt->attempt->id)->toBe(1);

    // Create outbox message
    $outboxMsg = IntegrationOutboxMessage::create([
        'uuid' => (string) Str::uuid(),
        'execution_uuid' => $executionUuid,
        'status' => 'pending',
        'available_at' => now(),
        'payload' => ['event' => 'user.synced'],
    ]);

    expect($execution->outboxMessages)->toHaveCount(1);
    expect($outboxMsg->execution->uuid)->toBe($executionUuid);
    expect($outboxMsg->payload)->toBe(['event' => 'user.synced']);

    // Create idempotency key
    $idempotencyKey = IntegrationIdempotencyKey::create([
        'connection_uuid' => $connection->uuid,
        'key' => 'idemp-key-999',
        'execution_uuid' => $executionUuid,
        'payload_hash' => 'sha256hashstring',
        'status' => 'completed',
        'response_snapshot' => ['data' => 'cached'],
        'expires_at' => now()->addHour(),
    ]);

    expect($connection->uuid)->toBe($idempotencyKey->connection_uuid);
    expect($idempotencyKey->execution->uuid)->toBe($executionUuid);
    expect($execution->idempotencyKeys)->toHaveCount(1);
    expect($idempotencyKey->response_snapshot)->toBe(['data' => 'cached']);
});
