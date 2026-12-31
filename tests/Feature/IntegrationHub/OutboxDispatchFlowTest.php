<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationExecutionAttempt;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/* End-to-end dispatch: real services and connector, faked HTTP transport. */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
    Http::preventStrayRequests();
    $this->freezeTime();
});

function submitExecution(array $data = []): IntegrationExecution
{
    // A literal public address keeps the SSRF check free of DNS lookups.
    $connection = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Flow ' . Str::random(6),
        'base_url' => 'https://93.184.216.34',
        'connector_type' => 'http_rest',
        'is_active' => true,
    ]);

    return app(ExecutionSubmissionServiceInterface::class)->submit($data + [
        'connection_uuid' => $connection->uuid,
        'action_name' => 'items',
        'payload' => ['method' => 'POST', 'payload' => ['name' => 'x']],
    ]);
}

function runDispatch(string $token = 'worker'): bool
{
    $dispatcher = app(OutboxDispatcherServiceInterface::class);
    $message = $dispatcher->claimBatch(1, $token)->first();

    return $dispatcher->dispatch($message, $token);
}

test('a submitted execution is sent and succeeds', function (): void {
    Http::fake(['*' => Http::response(['ok' => true], 201, ['Set-Cookie' => 'secret'])]);
    $execution = submitExecution();

    expect(runDispatch())->toBeTrue();

    Http::assertSent(fn ($request): bool => $request->method() === 'POST' && $request['name'] === 'x');
    $execution->refresh();
    expect($execution->status)->toBe('succeeded');
    expect($execution->result)->toEqual(['status' => 201, 'body' => ['ok' => true]]);
    expect(IntegrationOutboxMessage::first()->status)->toBe('published');
    expect(IntegrationExecutionAttempt::first()->status)->toBe('succeeded');
});

test('a final client error is not retried', function (int $status): void {
    Http::fake(['*' => Http::response('private body', $status)]);
    $execution = submitExecution();

    expect(runDispatch())->toBeFalse();
    expect($execution->refresh()->status)->toBe('failed');
    expect($execution->error)->toBe(['code' => "HTTP_ERROR_{$status}"]);
    expect(IntegrationOutboxMessage::first()->status)->toBe('failed');
})->with([400, 401, 403, 404, 409, 422]);

test('transient errors are retried with the expected delay', function (int $status, array $headers, int $delay): void {
    Http::fake(['*' => Http::response('', $status, $headers)]);
    $execution = submitExecution();

    runDispatch();

    $message = IntegrationOutboxMessage::first();
    expect($message->status)->toBe('retrying');
    expect($message->available_at->timestamp)->toBe(now()->addSeconds($delay)->timestamp);
    expect($execution->refresh()->status)->toBe('retrying');
})->with([
    [408, [], 50],
    [500, [], 50],
    [429, ['Retry-After' => '120'], 120],
    [503, ['Retry-After' => '99999'], 3600],
    [429, [], 50],
    [502, [], 50],
]);

test('a network failure is retried', function (): void {
    Http::fake(['*' => Http::failedConnection()]);
    $execution = submitExecution();

    expect(runDispatch())->toBeFalse();

    expect(IntegrationOutboxMessage::first()->status)->toBe('retrying');
    expect($execution->refresh()->error)->toBe(['code' => 'NETWORK_EXCEPTION']);
});

test('five failed attempts end in a permanent failure with full history', function (): void {
    Http::fake(['*' => Http::response('', 500)]);
    $execution = submitExecution();

    for ($i = 0; $i < 5; $i++) {
        runDispatch();
        $this->travel(2)->hours();
    }

    expect($execution->refresh()->status)->toBe('failed');
    expect(IntegrationOutboxMessage::first()->status)->toBe('failed');
    expect(IntegrationExecutionAttempt::orderBy('id')->pluck('id')->all())->toBe([1, 2, 3, 4, 5]);
});

test('cancelled or overdue executions are never sent', function (array $data, ?string $cancel, string $expected): void {
    Http::fake();
    $execution = submitExecution($data);
    if ($cancel !== null) {
        $execution->update(['status' => $cancel]);
    }

    expect(runDispatch())->toBeFalse();

    Http::assertNothingSent();
    expect($execution->refresh()->status)->toBe($expected);
    expect(IntegrationOutboxMessage::first()->status)->toBe('failed');
})->with([
    'cancelled' => [[], 'cancelled', 'cancelled'],
    'overdue' => [['deadline_at' => '2000-01-01 00:00:00'], null, 'timed_out'],
]);

test('a worker that lost its lease cannot record a result', function (): void {
    Http::fake(['*' => function () {
        IntegrationOutboxMessage::query()->update(['relay_token' => 'other-worker']);

        return Http::response(['ok' => true]);
    }]);
    $execution = submitExecution();

    expect(runDispatch())->toBeFalse();
    expect($execution->refresh()->status)->toBe('running');
    expect(IntegrationOutboxMessage::first()->relay_token)->toBe('other-worker');
});

test('a recovered message is sent again and the abandoned attempt is closed', function (): void {
    Http::fake(['*' => Http::sequence()->push(['ok' => true])->push(['ok' => true])]);
    $execution = submitExecution();
    $execution->update(['status' => 'running']);
    IntegrationExecutionAttempt::create(['execution_uuid' => $execution->uuid, 'id' => 1, 'status' => 'running']);
    IntegrationOutboxMessage::query()->update([
        'status' => 'running',
        'relay_token' => 'dead',
        'relay_expires_at' => now()->subMinute(),
        'attempt_count' => 1,
    ]);

    app(OutboxDispatcherServiceInterface::class)->recoverExpiredLeases();

    expect(runDispatch())->toBeTrue();
    expect(IntegrationExecutionAttempt::orderBy('id')->pluck('status')->all())->toBe(['failed', 'succeeded']);
    expect($execution->refresh()->status)->toBe('succeeded');
});

test('the idempotency record follows the outcome of its execution', function (int $http, string $expected): void {
    Http::fake(['*' => Http::response('', $http)]);
    $execution = submitExecution(['idempotency_key' => 'order-1']);
    $record = fn (): object => Illuminate\Support\Facades\DB::table('integration_idempotency_keys')->first();

    runDispatch();

    expect($record()->status)->toBe($expected);
    expect($record()->completed_at === null)->toBe($expected === 'processing');
    expect($record()->execution_uuid)->toBe($execution->uuid);
})->with([
    'success' => [200, 'completed'],
    'final failure' => [400, 'failed'],
    'retry pending' => [500, 'processing'],
]);
