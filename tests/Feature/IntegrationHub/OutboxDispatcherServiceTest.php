<?php

declare(strict_types=1);

namespace Tests\Feature\IntegrationHub;

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('outbox dispatcher claims batch successfully and respects available_at', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn Test',
        'base_url' => 'https://api.example.com',
        'is_active' => true,
    ]);

    $exec = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => 'pending',
    ]);

    $readyMsg = IntegrationOutboxMessage::create([
        'uuid' => (string) Str::uuid(),
        'execution_uuid' => $exec->uuid,
        'status' => 'pending',
        'available_at' => now()->subMinute(),
        'payload' => ['test' => true],
    ]);

    $futureMsg = IntegrationOutboxMessage::create([
        'uuid' => (string) Str::uuid(),
        'execution_uuid' => $exec->uuid,
        'status' => 'pending',
        'available_at' => now()->addHour(),
        'payload' => ['test' => false],
    ]);

    $dispatcher = app(OutboxDispatcherServiceInterface::class);
    $batch = $dispatcher->claimBatch(10, 'worker-token-1');

    expect($batch)->toHaveCount(1);
    expect($batch->first()->uuid)->toBe($readyMsg->uuid);
    expect($batch->first()->status)->toBe('running');
    expect($batch->first()->relay_token)->toBe('worker-token-1');
});

test('outbox dispatcher rejects stale lease or mismatched token', function () {
    $msg = IntegrationOutboxMessage::create([
        'uuid' => (string) Str::uuid(),
        'status' => 'running',
        'relay_token' => 'token-a',
        'relay_expires_at' => now()->addMinutes(5),
        'available_at' => now(),
    ]);

    $dispatcher = app(OutboxDispatcherServiceInterface::class);
    $success = $dispatcher->dispatch($msg, 'token-b');

    expect($success)->toBeFalse();
});

test('outbox dispatcher recovers expired leases', function () {
    $msg = IntegrationOutboxMessage::create([
        'uuid' => (string) Str::uuid(),
        'status' => 'running',
        'relay_token' => 'stale-token',
        'relay_expires_at' => now()->subMinute(),
        'available_at' => now()->subMinutes(10),
        'attempt_count' => 1,
    ]);

    $dispatcher = app(OutboxDispatcherServiceInterface::class);
    $recoveredCount = $dispatcher->recoverExpiredLeases();

    expect($recoveredCount)->toBe(1);

    $msg->refresh();
    expect($msg->status)->toBe('retrying');
    expect($msg->relay_token)->toBeNull();
});
