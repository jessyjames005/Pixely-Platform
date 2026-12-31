<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\ExecutionLifecycleServiceInterface;
use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationExecutionAttempt;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/*
 * Real multi-process tests: every worker is a separate PHP process sharing one
 * database. Data is committed, so this file does not use RefreshDatabase.
 */

beforeEach(function (): void {
    app()->register(IntegrationHubServiceProvider::class);
    $this->shared = sys_get_temp_dir() . '/pixely_outbox_' . Str::random(10);
    mkdir($this->shared);
    $this->processes = [];
    $driver = DB::connection()->getDriverName();

    if ($driver === 'sqlite') {
        $path = "{$this->shared}/database.sqlite";
        touch($path);
        config(['database.connections.sqlite.database' => $path]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        DB::statement('PRAGMA journal_mode=WAL');
        $this->env = ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $path];
    } else {
        // migrate:fresh is destructive: only ever run it on a test database.
        expect(DB::connection()->getDatabaseName())->toContain('test');
        Artisan::call('migrate:fresh', ['--force' => true]);
        $this->env = ['DB_CONNECTION' => $driver, 'DB_DATABASE' => DB::connection()->getDatabaseName()];
    }

    app(ExtensionMigrationRunner::class)->migrate('integration-hub');

    $this->connectionUuid = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Workers',
        'base_url' => 'https://93.184.216.34',
        'connector_type' => 'http_rest',
        'is_active' => true,
    ])->uuid;
});

afterEach(function (): void {
    foreach ($this->processes as $process) {
        $process->stop(0);
    }
    foreach (glob("{$this->shared}/*") as $file) {
        @unlink($file);
    }
    @rmdir($this->shared);
    RefreshDatabaseState::$migrated = false;
});

/** @return list<IntegrationExecution> */
function queueMessages(int $count): array
{
    return array_map(
        fn (int $i): IntegrationExecution => app(ExecutionSubmissionServiceInterface::class)->submit([
            'connection_uuid' => test()->connectionUuid,
            'action_name' => 'items',
            'payload' => ['method' => 'POST', 'payload' => ['marker' => "m{$i}"]],
        ]),
        range(1, $count),
    );
}

function startWorker(string $mode, int $id = 1, int $count = 1): Process
{
    $process = new Process(
        [PHP_BINARY, base_path('tests/Support/IntegrationHub/outbox_worker.php'), $mode, test()->shared, (string) $id, (string) $count],
        base_path(),
        test()->env,
        null,
        60,
    );
    $process->start();
    test()->processes = [...test()->processes, $process];

    return $process;
}

/** @return array{token: string, claimed: list<string>, results: list<bool>} */
function workerOutput(Process $process): array
{
    $process->wait();
    expect($process->getExitCode())->toBe(0, $process->getErrorOutput() . $process->getOutput());

    $decoded = json_decode($process->getOutput(), true);
    expect($decoded)->toBeArray(mb_substr($process->getOutput() . $process->getErrorOutput(), 0, 600));

    return $decoded;
}

/** Start a worker and wait until its HTTP request is in flight. */
function startHeldWorker(): Process
{
    $process = startWorker('hold');
    $deadline = microtime(true) + 30;

    while (! file_exists(test()->shared . '/inflight')) {
        expect($process->isRunning())->toBeTrue($process->getErrorOutput() . $process->getOutput());
        expect(microtime(true))->toBeLessThan($deadline);
        usleep(10000);
        clearstatcache();
    }

    return $process;
}

function expireLeases(): void
{
    IntegrationOutboxMessage::query()->where('status', 'running')->update(['relay_expires_at' => now()->subMinute()]);
}

/** @return list<string> */
function sentMarkers(): array
{
    return file(test()->shared . '/sent.log', FILE_IGNORE_NEW_LINES) ?: [];
}

test('concurrent workers never claim the same message', function (int $round): void {
    queueMessages(30);

    $workers = array_map(fn (int $id): Process => startWorker('claim', $id, 4), range(1, 4));
    $results = array_map(workerOutput(...), $workers);

    $claimed = array_merge(...array_column($results, 'claimed'));
    expect($claimed)->not->toBeEmpty();
    expect(array_unique($claimed))->toHaveCount(count($claimed));
    expect(array_unique(array_column($results, 'token')))->toHaveCount(4);

    foreach ($results as $result) {
        $owned = IntegrationOutboxMessage::query()->where('relay_token', $result['token'])->pluck('uuid')->all();
        expect($owned)->toEqualCanonicalizing($result['claimed']);
    }
})->with([1, 2, 3]);

test('several workers drain the outbox and send every message exactly once', function (int $round): void {
    queueMessages(40);

    $workers = array_map(fn (int $id): Process => startWorker('drain', $id, 4), range(1, 4));
    array_map(workerOutput(...), $workers);

    // A worker may leave when a batch was locked by the others: finish the rest.
    workerOutput(startWorker('drain', 5));

    expect(sentMarkers())->toHaveCount(40);
    expect(array_unique(sentMarkers()))->toHaveCount(40);
    expect(IntegrationExecution::query()->where('status', 'succeeded')->count())->toBe(40);
    expect(IntegrationOutboxMessage::query()->where('status', 'published')->count())->toBe(40);
    expect(IntegrationExecutionAttempt::query()->count())->toBe(40);
})->with([1, 2, 3]);

test('another message is processed while one is in flight', function (): void {
    queueMessages(2);
    $held = startHeldWorker();

    expect(workerOutput(startWorker('drain', 2))['results'])->toBe([true]);
    expect($held->isRunning())->toBeTrue();

    touch("{$this->shared}/release");
    expect(workerOutput($held)['results'])->toBe([true]);
});

test('the message of a killed worker is recovered once its lease expires', function (): void {
    [$execution] = queueMessages(1);
    startHeldWorker()->signal(9);
    $dispatcher = app(OutboxDispatcherServiceInterface::class);

    expect(IntegrationOutboxMessage::first()->status)->toBe('running');
    expect($dispatcher->recoverExpiredLeases())->toBe(0);
    expect(workerOutput(startWorker('drain', 2))['claimed'])->toBe([]);

    expireLeases();
    expect($dispatcher->recoverExpiredLeases())->toBe(1);
    expect(workerOutput(startWorker('drain', 3))['results'])->toBe([true]);

    expect($execution->refresh()->status)->toBe('succeeded');
    expect(IntegrationExecutionAttempt::query()->orderBy('id')->pluck('status')->all())->toBe(['failed', 'succeeded']);
});

test('a stale worker is fenced off after another worker takes over', function (): void {
    [$execution] = queueMessages(1);
    $stale = startHeldWorker();

    expireLeases();
    app(OutboxDispatcherServiceInterface::class)->recoverExpiredLeases();
    expect(workerOutput(startWorker('drain', 2))['results'])->toBe([true]);
    $publishedAt = IntegrationOutboxMessage::first()->published_at;

    touch("{$this->shared}/release");

    expect(workerOutput($stale)['results'])->toBe([false]);
    expect(IntegrationOutboxMessage::first()->published_at->equalTo($publishedAt))->toBeTrue();
    expect($execution->refresh()->status)->toBe('succeeded');
    expect(IntegrationExecutionAttempt::query()->orderBy('id')->pluck('status')->all())->toBe(['failed', 'succeeded']);
});

test('a cancellation during the request is not overwritten by the response', function (): void {
    [$execution] = queueMessages(1);
    $held = startHeldWorker();

    app(ExecutionLifecycleServiceInterface::class)->transition($execution->refresh(), ExecutionStatus::Cancelled);
    touch("{$this->shared}/release");
    workerOutput($held);

    expect($execution->refresh()->status)->toBe('cancelled');
});

test('concurrent idempotent submissions create one execution per key', function (int $round): void {
    $workers = array_map(fn (int $id): Process => startWorker('submit', $id, 4), range(1, 4));
    $results = array_map(workerOutput(...), $workers);

    $shared = array_map(fn (array $result): string => $result['results']['shared'], $results);
    expect(array_unique($shared))->toHaveCount(1);
    expect(IntegrationExecution::query()->count())->toBe(17);
    expect(IntegrationOutboxMessage::query()->count())->toBe(17);
})->with([1, 2, 3]);
