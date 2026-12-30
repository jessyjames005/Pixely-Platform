<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationIdempotencyKey;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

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

function setupTestEnvironment(): array
{
    $driver = DB::connection()->getDriverName();
    if ($driver === 'sqlite') {
        $sqlitePath = sys_get_temp_dir() . '/pixely_concurrency_' . Str::random(8) . '.sqlite';
        if (file_exists($sqlitePath)) {
            @unlink($sqlitePath);
        }
        touch($sqlitePath);

        config(['database.connections.sqlite.database' => $sqlitePath]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        app(ExtensionMigrationRunner::class)->migrate('integration-hub');

        return [
            'driver' => 'sqlite',
            'db_env' => [
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => $sqlitePath,
            ],
            'sqlite_path' => $sqlitePath,
        ];
    }

    // migrate:fresh is destructive: only ever run it on a test database.
    expect(DB::connection()->getDatabaseName())->toContain('test');
    Artisan::call('migrate:fresh', ['--force' => true]);
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');

    return [
        'driver' => 'mysql',
        'db_env' => [
            'DB_CONNECTION' => DB::getDefaultConnection(),
            'DB_HOST' => config('database.connections.mysql.host'),
            'DB_PORT' => config('database.connections.mysql.port'),
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'DB_USERNAME' => config('database.connections.mysql.username'),
            'DB_PASSWORD' => config('database.connections.mysql.password'),
        ],
        'sqlite_path' => null,
    ];
}

function teardownTestEnvironment(array $envInfo): void
{
    if ($envInfo['driver'] === 'sqlite' && !empty($envInfo['sqlite_path']) && file_exists($envInfo['sqlite_path'])) {
        @unlink($envInfo['sqlite_path']);
    }
    if ($envInfo['driver'] === 'mysql') {
        DB::table('integration_outbox_messages')->delete();
        DB::table('integration_executions')->delete();
        DB::table('integration_idempotency_keys')->delete();
        DB::table('integration_connections')->delete();
        RefreshDatabaseState::$migrated = false;
    }
}

function writeWorkerScript(string $scriptCode, string $prefix): string
{
    $autoloadPath = base_path('vendor/autoload.php');
    $bootstrapPath = base_path('bootstrap/app.php');
    $scriptCode = str_replace(
        "require __DIR__ . '/../../../../vendor/autoload.php';",
        "require '{$autoloadPath}';",
        $scriptCode
    );
    $scriptCode = str_replace(
        '$app = require __DIR__ . \'/../../../../bootstrap/app.php\';',
        "\$app = require '{$bootstrapPath}';",
        $scriptCode
    );
    $scriptPath = sys_get_temp_dir() . '/' . $prefix . '_' . Str::random(6) . '.php';
    file_put_contents($scriptPath, $scriptCode);
    return $scriptPath;
}

test('deterministic synchronization barrier & genuine concurrency scenario A - identical concurrent submissions', function () {
    $envInfo = setupTestEnvironment();
    $dbEnv = $envInfo['db_env'];

    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Concurrent Conn A',
        'base_url' => 'https://api.example.com',
    ]);

    $workerCount = 3;
    $barrier = createBarrier($workerCount);
    $barrierDir = $barrier['dir'];
    $connectionUuid = $conn->uuid;
    $idempotencyKey = 'scenario-a-sync-key';
    $payloadJson = json_encode(['task' => 'sync', 'batch' => 777]);

    $workerScript = <<<'PHP'
<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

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

if ($dbDriver === 'sqlite') {
    \Illuminate\Support\Facades\DB::statement('PRAGMA journal_mode=WAL;');
    \Illuminate\Support\Facades\DB::statement('PRAGMA busy_timeout=5000;');
}

$countsBefore = [
    'executions' => \App\Extensions\IntegrationHub\Models\IntegrationExecution::query()->count(),
    'outbox' => \App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage::query()->count(),
    'keys' => \App\Extensions\IntegrationHub\Models\IntegrationIdempotencyKey::query()->count(),
];

$readyFile = $barrierDir . 'worker_' . $workerId . '.ready';
$readyTime = microtime(true);
file_put_contents($readyFile, json_encode(['pid' => $pid, 'time' => $readyTime]));

$timeout = time() + 15;
while (true) {
    $readyFiles = glob($barrierDir . 'worker_*.ready');
    if (count($readyFiles) >= %d) {
        break;
    }
    if (time() > $timeout) {
        echo json_encode(['status' => 'error', 'message' => 'Barrier timeout waiting for workers']);
        exit(1);
    }
    usleep(10000);
}

$enterTime = microtime(true);
$enterFile = $barrierDir . 'worker_' . $workerId . '.entering';
file_put_contents($enterFile, json_encode(['pid' => $pid, 'time' => $enterTime]));

$retryCount = 0;
$lockErrors = 0;
$execution = null;

while ($retryCount < 5) {
    try {
        $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
        $execution = $service->submit([
            'connection_uuid' => $connectionUuid,
            'action_name' => 'sync.batch',
            'idempotency_key' => $idempotencyKey,
            'payload' => json_decode($payloadJson, true),
        ]);
        break;
    } catch (\Illuminate\Database\QueryException $e) {
        $lockErrors++;
        $retryCount++;
        usleep(50000 * $retryCount);
    } catch (\Throwable $e) {
        if (str_contains($e->getMessage(), 'database is locked') || str_contains($e->getMessage(), 'Deadlock')) {
            $lockErrors++;
            $retryCount++;
            usleep(50000 * $retryCount);
            continue;
        }
        throw $e;
    }
}

$exitTime = microtime(true);
$exitFile = $barrierDir . 'worker_' . $workerId . '.exiting';
file_put_contents($exitFile, json_encode(['pid' => $pid, 'time' => $exitTime]));

$countsAfter = [
    'executions' => \App\Extensions\IntegrationHub\Models\IntegrationExecution::query()->count(),
    'outbox' => \App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage::query()->count(),
    'keys' => \App\Extensions\IntegrationHub\Models\IntegrationIdempotencyKey::query()->count(),
];

echo json_encode([
    'status' => 'success',
    'pid' => $pid,
    'driver' => $dbDriver,
    'db' => $dbName,
    'execution_uuid' => $execution?->uuid,
    'ready_time' => $readyTime,
    'enter_time' => $enterTime,
    'exit_time' => $exitTime,
    'retry_count' => $retryCount,
    'lock_errors' => $lockErrors,
    'counts_before' => $countsBefore,
    'counts_after' => $countsAfter,
]);
PHP;

    $scriptPath = writeWorkerScript(sprintf($workerScript, $workerCount), 'sync_worker_a');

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
            $errorOutput = trim($processes[$i]->getErrorOutput());
            $results[$i] = json_decode($output, true);
            if ($results[$i] === null) {
                throw new \RuntimeException("Worker {$i} failed. Output: [{$output}], Error: [{$errorOutput}]");
            }
        }

        foreach ($results as $i => $res) {
            expect($res['status'])->toBe('success', "Worker {$i} failed: " . ($res['message'] ?? 'unknown'));
            expect($res['db'])->not->toBeEmpty();
        }

        $firstUuid = $results[1]['execution_uuid'];
        for ($i = 2; $i <= $workerCount; $i++) {
            expect($results[$i]['execution_uuid'])->toBe($firstUuid);
        }

        expect(array_unique(array_column($results, 'pid')))->toHaveCount($workerCount);

        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
    } finally {
        if (file_exists($scriptPath)) {
            @unlink($scriptPath);
        }
        cleanupBarrier($barrier);
        teardownTestEnvironment($envInfo);
    }
});

test('deterministic synchronization barrier & genuine concurrency scenario B - conflicting submissions', function () {
    $envInfo = setupTestEnvironment();
    $dbEnv = $envInfo['db_env'];

    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Concurrent Conn B',
        'base_url' => 'https://api.example.com',
    ]);

    $workerCount = 2;
    $barrier = createBarrier($workerCount);
    $barrierDir = $barrier['dir'];
    $connectionUuid = $conn->uuid;
    $idempotencyKey = 'scenario-b-sync-key';

    $workerScript = <<<'PHP'
<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$workerId = (int) $argv[1];
$barrierDir = $argv[2];
$connectionUuid = $argv[3];
$idempotencyKey = $argv[4];

$pid = getmypid();
$dbDriver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
$dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();

if ($dbDriver === 'sqlite') {
    \Illuminate\Support\Facades\DB::statement('PRAGMA journal_mode=WAL;');
    \Illuminate\Support\Facades\DB::statement('PRAGMA busy_timeout=5000;');
}

$payload = ($workerId === 1) ? ['version' => 1] : ['version' => 2];

$readyFile = $barrierDir . 'worker_' . $workerId . '.ready';
$readyTime = microtime(true);
file_put_contents($readyFile, json_encode(['pid' => $pid, 'time' => $readyTime]));

$timeout = time() + 15;
while (true) {
    $readyFiles = glob($barrierDir . 'worker_*.ready');
    if (count($readyFiles) >= %d) {
        break;
    }
    if (time() > $timeout) {
        echo json_encode(['status' => 'error', 'message' => 'Barrier timeout']);
        exit(1);
    }
    usleep(10000);
}

$enterTime = microtime(true);
$retryCount = 0;
$lockErrors = 0;
$executionUuid = null;
$errorClass = null;
$errorMessage = null;

while ($retryCount < 5) {
    try {
        $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
        $execution = $service->submit([
            'connection_uuid' => $connectionUuid,
            'action_name' => 'sync.batch',
            'idempotency_key' => $idempotencyKey,
            'payload' => $payload,
        ]);
        $executionUuid = $execution->uuid;
        break;
    } catch (\App\Extensions\IntegrationHub\Exceptions\IdempotencyConflictException $e) {
        $errorClass = get_class($e);
        $errorMessage = $e->getMessage();
        break;
    } catch (\Throwable $e) {
        if (str_contains($e->getMessage(), 'database is locked') || str_contains($e->getMessage(), 'Deadlock')) {
            $lockErrors++;
            $retryCount++;
            usleep(50000 * $retryCount);
            continue;
        }
        $errorClass = get_class($e);
        $errorMessage = $e->getMessage();
        break;
    }
}

$exitTime = microtime(true);

echo json_encode([
    'status' => $executionUuid ? 'success' : 'error',
    'pid' => $pid,
    'driver' => $dbDriver,
    'db' => $dbName,
    'execution_uuid' => $executionUuid,
    'class' => $errorClass,
    'message' => $errorMessage,
    'retry_count' => $retryCount,
    'lock_errors' => $lockErrors,
]);
PHP;

    $scriptPath = writeWorkerScript(sprintf($workerScript, $workerCount), 'sync_worker_b');

    try {
        $p1 = new Process(['php', $scriptPath, '1', $barrierDir, $connectionUuid, $idempotencyKey], base_path(), $dbEnv);
        $p2 = new Process(['php', $scriptPath, '2', $barrierDir, $connectionUuid, $idempotencyKey], base_path(), $dbEnv);

        $p1->start();
        $p2->start();

        $p1->wait();
        $p2->wait();

        $res1 = json_decode(trim($p1->getOutput()), true);
        $res2 = json_decode(trim($p2->getOutput()), true);

        if ($res1 === null) {
            throw new \RuntimeException("Worker 1 failed. Output: [{$p1->getOutput()}], Error: [{$p1->getErrorOutput()}]");
        }
        if ($res2 === null) {
            throw new \RuntimeException("Worker 2 failed. Output: [{$p2->getOutput()}], Error: [{$p2->getErrorOutput()}]");
        }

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
        teardownTestEnvironment($envInfo);
    }
});

test('deterministic synchronization barrier & genuine concurrency scenario C - connection isolation', function () {
    $envInfo = setupTestEnvironment();
    $dbEnv = $envInfo['db_env'];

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

    $workerCount = 2;
    $barrier = createBarrier($workerCount);
    $barrierDir = $barrier['dir'];
    $idempotencyKey = 'shared-key-c';

    $workerScript = <<<'PHP'
<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$workerId = (int) $argv[1];
$barrierDir = $argv[2];
$connUuid1 = $argv[3];
$connUuid2 = $argv[4];
$idempotencyKey = $argv[5];

$pid = getmypid();
$dbDriver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
$dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();

if ($dbDriver === 'sqlite') {
    \Illuminate\Support\Facades\DB::statement('PRAGMA journal_mode=WAL;');
    \Illuminate\Support\Facades\DB::statement('PRAGMA busy_timeout=5000;');
}

$connUuid = ($workerId === 1) ? $connUuid1 : $connUuid2;

$readyFile = $barrierDir . 'worker_' . $workerId . '.ready';
file_put_contents($readyFile, json_encode(['pid' => $pid]));

$timeout = time() + 15;
while (true) {
    $readyFiles = glob($barrierDir . 'worker_*.ready');
    if (count($readyFiles) >= %d) {
        break;
    }
    if (time() > $timeout) {
        echo json_encode(['status' => 'error', 'message' => 'Barrier timeout']);
        exit(1);
    }
    usleep(10000);
}

$retryCount = 0;
$execution = null;
while ($retryCount < 5) {
    try {
        $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
        $execution = $service->submit([
            'connection_uuid' => $connUuid,
            'action_name' => 'sync',
            'idempotency_key' => $idempotencyKey,
            'payload' => ['data' => 10],
        ]);
        break;
    } catch (\Illuminate\Database\QueryException $e) {
        $retryCount++;
        usleep(50000 * $retryCount);
    } catch (\Throwable $e) {
        if (str_contains($e->getMessage(), 'database is locked') || str_contains($e->getMessage(), 'Deadlock')) {
            $retryCount++;
            usleep(50000 * $retryCount);
            continue;
        }
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage(),
        ]);
        exit(0);
    }
}

echo json_encode([
    'status' => 'success',
    'pid' => $pid,
    'execution_uuid' => $execution->uuid,
]);
PHP;

    $scriptPath = writeWorkerScript(sprintf($workerScript, $workerCount), 'sync_worker_c');

    try {
        $p1 = new Process(['php', $scriptPath, '1', $barrierDir, $conn1->uuid, $conn2->uuid, $idempotencyKey], base_path(), $dbEnv);
        $p2 = new Process(['php', $scriptPath, '2', $barrierDir, $conn1->uuid, $conn2->uuid, $idempotencyKey], base_path(), $dbEnv);

        $p1->start();
        $p2->start();

        $p1->wait();
        $p2->wait();

        $res1 = json_decode(trim($p1->getOutput()), true);
        $res2 = json_decode(trim($p2->getOutput()), true);

        if ($res1 === null) {
            throw new \RuntimeException("Worker 1 failed. Output: [{$p1->getOutput()}], Error: [{$p1->getErrorOutput()}]");
        }
        if ($res2 === null) {
            throw new \RuntimeException("Worker 2 failed. Output: [{$p2->getOutput()}], Error: [{$p2->getErrorOutput()}]");
        }

        if ($res1['status'] !== 'success') {
            throw new \RuntimeException('Worker 1 error message: ' . ($res1['message'] ?? 'none'));
        }
        if ($res2['status'] !== 'success') {
            throw new \RuntimeException('Worker 2 error message: ' . ($res2['message'] ?? 'none'));
        }
        expect($res1['execution_uuid'])->not->toBe($res2['execution_uuid']);

        expect(IntegrationExecution::query()->count())->toBe(2);
        expect(IntegrationOutboxMessage::query()->count())->toBe(2);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(2);
    } finally {
        if (file_exists($scriptPath)) {
            @unlink($scriptPath);
        }
        cleanupBarrier($barrier);
        teardownTestEnvironment($envInfo);
    }
});

test('deterministic synchronization barrier & scenario D - concurrent rollback and retry sequence', function () {
    $envInfo = setupTestEnvironment();
    $dbEnv = $envInfo['db_env'];

    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn Rollback Sync',
        'base_url' => 'https://api.example.com',
    ]);

    $workerCount = 2;
    $barrier = createBarrier($workerCount);
    $barrierDir = $barrier['dir'];
    $connectionUuid = $conn->uuid;
    $idempotencyKey = 'rollback-sync-key';

    $workerScript = <<<'PHP'
<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$workerId = (int) $argv[1];
$barrierDir = $argv[2];
$connectionUuid = $argv[3];
$idempotencyKey = $argv[4];

$pid = getmypid();
$dbDriver = \Illuminate\Support\Facades\DB::connection()->getDriverName();

if ($dbDriver === 'sqlite') {
    \Illuminate\Support\Facades\DB::statement('PRAGMA journal_mode=WAL;');
    \Illuminate\Support\Facades\DB::statement('PRAGMA busy_timeout=5000;');
}

$readyFile = $barrierDir . 'worker_' . $workerId . '.ready';
file_put_contents($readyFile, json_encode(['pid' => $pid]));

$timeout = time() + 15;
while (true) {
    $readyFiles = glob($barrierDir . 'worker_*.ready');
    if (count($readyFiles) >= %d) {
        break;
    }
    if (time() > $timeout) {
        echo json_encode(['status' => 'error', 'message' => 'Barrier timeout']);
        exit(1);
    }
    usleep(10000);
}

try {
    $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
    $executionRepo = app(\App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface::class);

    if ($workerId === 1) {
        $outboxRepoMock = Mockery::mock(\App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface::class);
        $outboxRepoMock->shouldReceive('create')->once()->andThrow(new \RuntimeException('Injected outbox persistence failure'));

        $faultyService = new \App\Extensions\IntegrationHub\Services\ExecutionSubmissionService(
            $executionRepo,
            $outboxRepoMock
        );

        $signalFile = $barrierDir . 'worker_1.active';
        file_put_contents($signalFile, json_encode(['pid' => $pid]));

        $faultyService->submit([
            'connection_uuid' => $connectionUuid,
            'action_name' => 'sync',
            'idempotency_key' => $idempotencyKey,
            'payload' => ['test' => 1],
        ]);

        echo json_encode(['status' => 'failure_expected', 'pid' => $pid]);
    } else {
        $timeoutWorkerA = time() + 10;
        while (!file_exists($barrierDir . 'worker_1.active')) {
            if (time() > $timeoutWorkerA) {
                break;
            }
            usleep(20000);
        }
        usleep(50000);

        $retryCount = 0;
        $execution = null;
        while ($retryCount < 5) {
            try {
                $execution = $service->submit([
                    'connection_uuid' => $connectionUuid,
                    'action_name' => 'sync',
                    'idempotency_key' => $idempotencyKey,
                    'payload' => ['test' => 1],
                ]);
                break;
            } catch (\Throwable $e) {
                $retryCount++;
                usleep(50000 * $retryCount);
            }
        }

        echo json_encode([
            'status' => 'success',
            'pid' => $pid,
            'execution_uuid' => $execution?->uuid,
            'retry_count' => $retryCount,
        ]);
    }
} catch (\Throwable $e) {
    if ($workerId === 1 && str_contains($e->getMessage(), 'Injected outbox persistence failure')) {
        echo json_encode(['status' => 'success_injected_failure', 'pid' => $pid]);
    } else {
        echo json_encode(['status' => 'error', 'pid' => $pid, 'message' => $e->getMessage()]);
    }
}
PHP;

    $scriptPath = writeWorkerScript(sprintf($workerScript, $workerCount), 'sync_worker_d');

    try {
        $p1 = new Process(['php', $scriptPath, '1', $barrierDir, $connectionUuid, $idempotencyKey], base_path(), $dbEnv);
        $p2 = new Process(['php', $scriptPath, '2', $barrierDir, $connectionUuid, $idempotencyKey], base_path(), $dbEnv);

        $p1->start();
        $p2->start();

        $p1->wait();
        $p2->wait();

        $res1 = json_decode(trim($p1->getOutput()), true);
        $res2 = json_decode(trim($p2->getOutput()), true);

        if ($res1 === null) {
            throw new \RuntimeException("Worker 1 failed. Output: [{$p1->getOutput()}], Error: [{$p1->getErrorOutput()}]");
        }
        if ($res2 === null) {
            throw new \RuntimeException("Worker 2 failed. Output: [{$p2->getOutput()}], Error: [{$p2->getErrorOutput()}]");
        }

        expect($res1['status'])->toBe('success_injected_failure');
        expect($res2['status'])->toBe('success');
        expect($res2['execution_uuid'])->not->toBeNull();

        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
    } finally {
        if (file_exists($scriptPath)) {
            @unlink($scriptPath);
        }
        cleanupBarrier($barrier);
        teardownTestEnvironment($envInfo);
    }
});
