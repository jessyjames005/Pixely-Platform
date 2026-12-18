<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\ExecutionLifecycleServiceInterface;
use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Exceptions\InvalidExecutionTransitionException;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('allowed transitions and timestamp management work correctly', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);

    $execution = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => ExecutionStatus::Pending->value,
    ]);

    $lifecycle = app(ExecutionLifecycleServiceInterface::class);

    // 1. Pending -> Queued
    $execution = $lifecycle->transition($execution, ExecutionStatus::Queued);
    expect($execution->status)->toBe('queued');
    expect($execution->started_at)->toBeNull();

    // 2. Queued -> Running (sets started_at)
    $execution = $lifecycle->transition($execution, ExecutionStatus::Running);
    expect($execution->status)->toBe('running');
    expect($execution->started_at)->not->toBeNull();
    $firstStartedAt = $execution->started_at;

    // 3. Running -> Retrying (started_at preserved)
    $execution = $lifecycle->transition($execution, ExecutionStatus::Retrying);
    expect($execution->status)->toBe('retrying');
    expect($execution->started_at)->toEqual($firstStartedAt);

    // 4. Retrying -> Queued
    $execution = $lifecycle->transition($execution, ExecutionStatus::Queued);
    expect($execution->status)->toBe('queued');

    // 5. Queued -> Running
    $execution = $lifecycle->transition($execution, ExecutionStatus::Running);
    expect($execution->status)->toBe('running');

    // 6. Running -> Succeeded (sets completed_at)
    $execution = $lifecycle->transition($execution, ExecutionStatus::Succeeded);
    expect($execution->status)->toBe('succeeded');
    expect($execution->completed_at)->not->toBeNull();
});

test('terminal state immutability rejects further transitions', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);

    $execution = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => ExecutionStatus::Pending->value,
    ]);

    $lifecycle = app(ExecutionLifecycleServiceInterface::class);

    $execution = $lifecycle->transition($execution, ExecutionStatus::Cancelled, 'User requested cancel');
    expect($execution->status)->toBe('cancelled');
    expect($execution->cancelled_at)->not->toBeNull();
    expect($execution->cancellation_reason)->toBe('User requested cancel');

    // Attempting transition from terminal state (cancelled -> running) should throw exception
    expect(fn () => $lifecycle->transition($execution, ExecutionStatus::Running))
        ->toThrow(InvalidExecutionTransitionException::class);
});

test('forbidden transitions throw invalid transition exception', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);

    $execution = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => ExecutionStatus::Pending->value,
    ]);

    $lifecycle = app(ExecutionLifecycleServiceInterface::class);

    // Pending -> Succeeded is forbidden
    expect(fn () => $lifecycle->transition($execution, ExecutionStatus::Succeeded))
        ->toThrow(InvalidExecutionTransitionException::class);
});

test('failure and timeout timestamp management work correctly', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);

    $exec1 = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => ExecutionStatus::Running->value,
    ]);

    $exec2 = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => ExecutionStatus::Running->value,
    ]);

    $lifecycle = app(ExecutionLifecycleServiceInterface::class);

    $exec1 = $lifecycle->transition($exec1, ExecutionStatus::Failed);
    expect($exec1->status)->toBe('failed');
    expect($exec1->failed_at)->not->toBeNull();

    $exec2 = $lifecycle->transition($exec2, ExecutionStatus::TimedOut);
    expect($exec2->status)->toBe('timed_out');
    expect($exec2->failed_at)->not->toBeNull();
});

test('lifecycle transitions are transaction safe and rollback correctly on error', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn',
        'base_url' => 'https://api.example.com',
    ]);

    $execution = IntegrationExecution::create([
        'uuid' => (string) Str::uuid(),
        'connection_uuid' => $conn->uuid,
        'action_name' => 'test.action',
        'status' => ExecutionStatus::Pending->value,
    ]);

    $lifecycle = app(ExecutionLifecycleServiceInterface::class);

    try {
        DB::transaction(function () use ($lifecycle, $execution) {
            $lifecycle->transition($execution, ExecutionStatus::Queued);
            throw new \RuntimeException('Intentional rollback');
        });
    } catch (\RuntimeException $e) {
        // Expected
    }

    $fresh = $execution->fresh();
    expect($fresh->status)->toBe('pending');
});
