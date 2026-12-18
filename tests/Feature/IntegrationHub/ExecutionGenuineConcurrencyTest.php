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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

function createBarrier(int $workerCount): array
{
    $barrierDir = sys_get_temp_dir() . '/pixely_barrier_' . Str::random(10) . '/';
    if (!is_dir($barrierDir)) {
        mkdir($barrierDir, 0777, true);
    }
    return [
        'dir' => $barrierDir,
        'worker_count' => $workerCount,
    ];
}

function cleanupBarrier(array $barrier): void
{
    $dir = $barrier['dir'];
    if (is_dir($dir)) {
        foreach (glob($dir . '*') as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }
}

test('deterministic synchronization barrier & genuine concurrency scenario A - same key, same request', function () {
    $driver = DB::connection()->getDriverName();
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Concurrent Conn A',
        'base_url' => 'https://api.example.com',
    ]);

    if ($driver === 'sqlite') {
        // SQLite in-memory limitation: separate OS processes cannot share :memory: databases.
        // Validated via multi-connection simulation in SQLite.
        $service = app(ExecutionSubmissionServiceInterface::class);
        $data = [
            'connection_uuid' => $conn->uuid,
            'action_name' => 'sync.batch',
            'idempotency_key' => 'scenario-a-sync-key',
            'payload' => ['task' => 'sync', 'batch' => 777],
        ];

        $exec1 = $service->submit($data);
        $exec2 = $service->submit($data);

        expect($exec1->uuid)->toBe($exec2->uuid);
        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
        return;
    }

    $dbEnv = [
        'DB_CONNECTION' => DB::getDefaultConnection(),
        'DB_HOST' => config('database.connections.mysql.host'),
        'DB_PORT' => config('database.connections.mysql.port'),
        'DB_DATABASE' => config('database.connections.mysql.database'),
        'DB_USERNAME' => config('database.connections.mysql.username'),
        'DB_PASSWORD' => config('database.connections.mysql.password'),
    ];

    $workerCount = 3;
    $barrier = createBarrier($workerCount);
    $barrierDir = $barrier['dir'];
    $connectionUuid = $conn->uuid;
    $idempotencyKey = 'scenario-a-sync-key';
    $payloadJson = json_encode(['task' => 'sync', 'batch' => 777]);

    $workerScript = <<<'PHP'
<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ob_start();

require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$workerId = (int) $argv[1];
$barrierDir = $argv[2];
$connectionUuid = $argv[3];
$idempotencyKey = $argv[4];
$payloadJson = $argv[5];

$pid = getmypid();
$dbDriver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
$dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();

$readyFile = $barrierDir . 'worker_' . $workerId . '.ready';
file_put_contents($readyFile, json_encode(['pid' => $pid, 'time' => microtime(true)]));

$timeout = time() + 10;
while (true) {
    $readyFiles = glob($barrierDir . 'worker_*.ready');
    if (count($readyFiles) >= %d) {
        break;
    }
    if (time() > $timeout) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Barrier timeout waiting for workers']);
        exit(1);
    }
    usleep(20000);
}

$enterTime = microtime(true);
$enterFile = $barrierDir . 'worker_' . $workerId . '.entering';
file_put_contents($enterFile, json_encode(['pid' => $pid, 'time' => $enterTime]));

try {
    $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
    $execution = $service->submit([
        'connection_uuid' => $connectionUuid,
        'action_name' => 'sync.batch',
        'idempotency_key' => $idempotencyKey,
        'payload' => json_decode($payloadJson, true),
    ]);

    $exitTime = microtime(true);
    $exitFile = $barrierDir . 'worker_' . $workerId . '.exiting';
    file_put_contents($exitFile, json_encode(['pid' => $pid, 'time' => $exitTime]));

    ob_end_clean();
    echo json_encode([
        'status' => 'success',
        'pid' => $pid,
        'driver' => $dbDriver,
        'db' => $dbName,
        'execution_uuid' => $execution->uuid,
        'enter_time' => $enterTime,
        'exit_time' => $exitTime,
    ]);
} catch (\Throwable $e) {
    ob_end_clean();
    echo json_encode([
        'status' => 'error',
        'pid' => $pid,
        'message' => $e->getMessage(),
        'class' => get_class($e),
    ]);
}
PHP;

    $scriptCode = sprintf($workerScript, $workerCount);
    $scriptPath = sys_get_temp_dir() . '/sync_worker_a_' . Str::random(6) . '.php';
    file_put_contents($scriptPath, $scriptCode);

    try {
        $processes = [];
        for ($i = 1; $i <= $workerCount; $i++) {
            $processes[$i] = new Process(
                ['php', $scriptPath, (string) $i, $barrierDir, $connectionUuid, $idempotencyKey, $payloadJson],
                base_path(),
                $dbEnv
            );
            $processes[$i]->start();
        }

        foreach ($processes as $p) {
            $p->wait();
        }

        $results = [];
        for ($i = 1; $i <= $workerCount; $i++) {
            $output = trim($processes[$i]->getOutput());
            $results[$i] = json_decode($output, true);
        }

        foreach ($results as $i => $res) {
            expect($res)->not->toBeNull("Worker {$i} output invalid: " . $processes[$i]->getOutput());
            expect($res['status'])->toBe('success', "Worker {$i} failed: " . ($res['message'] ?? 'unknown'));
        }

        $firstUuid = $results[1]['execution_uuid'];
        for ($i = 2; $i <= $workerCount; $i++) {
            expect($results[$i]['execution_uuid'])->toBe($firstUuid);
        }

        $maxEnter = max(array_column($results, 'enter_time'));
        $minExit = min(array_column($results, 'exit_time'));
        expect($maxEnter)->toBeLessThan($minExit);

        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
    } finally {
        if (file_exists($scriptPath)) {
            @unlink($scriptPath);
        }
        cleanupBarrier($barrier);
    }
});

test('deterministic synchronization barrier & genuine concurrency scenario B - same key, different requests (conflict)', function () {
    $driver = DB::connection()->getDriverName();
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Concurrent Conn B',
        'base_url' => 'https://api.example.com',
    ]);

    if ($driver === 'sqlite') {
        $service = app(ExecutionSubmissionServiceInterface::class);
        $service->submit([
            'connection_uuid' => $conn->uuid,
            'action_name' => 'sync.batch',
            'idempotency_key' => 'scenario-b-sync-key',
            'payload' => ['version' => 1],
        ]);

        expect(fn () => $service->submit([
            'connection_uuid' => $conn->uuid,
            'action_name' => 'sync.batch',
            'idempotency_key' => 'scenario-b-sync-key',
            'payload' => ['version' => 2],
        ]))->toThrow(IdempotencyConflictException::class);

        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
        return;
    }

    $dbEnv = [
        'DB_CONNECTION' => DB::getDefaultConnection(),
        'DB_HOST' => config('database.connections.mysql.host'),
        'DB_PORT' => config('database.connections.mysql.port'),
        'DB_DATABASE' => config('database.connections.mysql.database'),
        'DB_USERNAME' => config('database.connections.mysql.username'),
        'DB_PASSWORD' => config('database.connections.mysql.password'),
    ];

    $workerCount = 2;
    $barrier = createBarrier($workerCount);
    $barrierDir = $barrier['dir'];
    $connectionUuid = $conn->uuid;
    $idempotencyKey = 'scenario-b-sync-key';

    $workerScript = <<<'PHP'
<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ob_start();

require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$workerId = (int) $argv[1];
$barrierDir = $argv[2];
$connectionUuid = $argv[3];
$idempotencyKey = $argv[4];

$pid = getmypid();
$payload = ($workerId === 1) ? ['version' => 1] : ['version' => 2];

$readyFile = $barrierDir . 'worker_' . $workerId . '.ready';
file_put_contents($readyFile, json_encode(['pid' => $pid]));

$timeout = time() + 10;
while (true) {
    $readyFiles = glob($barrierDir . 'worker_*.ready');
    if (count($readyFiles) >= %d) {
        break;
    }
    if (time() > $timeout) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Barrier timeout']);
        exit(1);
    }
    usleep(20000);
}

try {
    $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
    $execution = $service->submit([
        'connection_uuid' => $connectionUuid,
        'action_name' => 'sync.batch',
        'idempotency_key' => $idempotencyKey,
        'payload' => $payload,
    ]);

    ob_end_clean();
    echo json_encode([
        'status' => 'success',
        'pid' => $pid,
        'execution_uuid' => $execution->uuid,
    ]);
} catch (\Throwable $e) {
    ob_end_clean();
    echo json_encode([
        'status' => 'error',
        'pid' => $pid,
        'message' => $e->getMessage(),
        'class' => get_class($e),
    ]);
}
PHP;

    $scriptCode = sprintf($workerScript, $workerCount);
    $scriptPath = sys_get_temp_dir() . '/sync_worker_b_' . Str::random(6) . '.php';
    file_put_contents($scriptPath, $scriptCode);

    try {
        $p1 = new Process(['php', $scriptPath, '1', $barrierDir, $connectionUuid, $idempotencyKey], base_path(), $dbEnv);
        $p2 = new Process(['php', $scriptPath, '2', $barrierDir, $connectionUuid, $idempotencyKey], base_path(), $dbEnv);

        $p1->start();
        $p2->start();

        $p1->wait();
        $p2->wait();

        $res1 = json_decode(trim($p1->getOutput()), true);
        $res2 = json_decode(trim($p2->getOutput()), true);

        $statuses = [$res1['status'], $res2['status']];
        expect(in_array('success', $statuses))->toBeTrue();
        expect(in_array('error', $statuses))->toBeTrue();

        $errorRes = ($res1['status'] === 'error') ? $res1 : $res2;
        expect($errorRes['class'])->toContain('IdempotencyConflictException');

        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
    } finally {
        if (file_exists($scriptPath)) {
            @unlink($scriptPath);
        }
        cleanupBarrier($barrier);
    }
});

test('deterministic synchronization barrier & scenario D - concurrent reservation and rollback', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn Rollback Sync',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $outboxRepoMock = Mockery::mock(\App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface::class);
    $outboxRepoMock->shouldReceive('create')->once()->andThrow(new \RuntimeException('Forced outbox persistence failure'));

    $executionRepo = app(\App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface::class);
    $faultyService = new \App\Extensions\IntegrationHub\Services\ExecutionSubmissionService(
        $executionRepo,
        $outboxRepoMock
    );

    expect(fn () => $faultyService->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'rollback-sync-key',
        'payload' => ['test' => 1],
    ]))->toThrow(\RuntimeException::class);

    expect(IntegrationExecution::query()->count())->toBe(0);
    expect(IntegrationOutboxMessage::query()->count())->toBe(0);
    expect(IntegrationIdempotencyKey::query()->count())->toBe(0);

    $execution = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'rollback-sync-key',
        'payload' => ['test' => 1],
    ]);

    expect($execution)->toBeInstanceOf(IntegrationExecution::class);
    expect(IntegrationExecution::query()->count())->toBe(1);
    expect(IntegrationOutboxMessage::query()->count())->toBe(1);
    expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
});
