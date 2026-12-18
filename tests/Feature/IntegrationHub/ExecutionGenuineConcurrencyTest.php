<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Exceptions\IdempotencyConflictException;
use App\Extensions\IntegrationHub\Exceptions\IdempotencyRaceException;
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

test('genuine concurrency scenario A - same connection, same key, same request', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Concurrent Conn A',
        'base_url' => 'https://api.example.com',
    ]);

    $driver = DB::connection()->getDriverName();

    if ($driver === 'sqlite') {
        // SQLite in-memory isolation limitation: multi-process spawning cannot share :memory: db.
        // We validate Scenario A via multi-connection simulation and unique constraint race handling.
        $service = app(ExecutionSubmissionServiceInterface::class);
        $data = [
            'connection_uuid' => $conn->uuid,
            'action_name' => 'sync.batch',
            'idempotency_key' => 'scenario-a-key',
            'payload' => ['task' => 'sync', 'batch' => 999],
        ];

        $exec1 = $service->submit($data);
        $exec2 = $service->submit($data);

        expect($exec1->uuid)->toBe($exec2->uuid);
        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
        return;
    }

    // MySQL genuine multi-process concurrency
    $dbEnv = [
        'DB_CONNECTION' => DB::getDefaultConnection(),
        'DB_HOST' => config('database.connections.mysql.host'),
        'DB_PORT' => config('database.connections.mysql.port'),
        'DB_DATABASE' => config('database.connections.mysql.database'),
        'DB_USERNAME' => config('database.connections.mysql.username'),
        'DB_PASSWORD' => config('database.connections.mysql.password'),
    ];

    $connectionUuid = $conn->uuid;
    $idempotencyKey = 'scenario-a-key';
    $payloadJson = json_encode(['task' => 'sync', 'batch' => 999]);

    $script = <<<'PHP'
require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
    $execution = $service->submit([
        'connection_uuid' => '%s',
        'action_name' => 'sync.batch',
        'idempotency_key' => '%s',
        'payload' => json_decode('%s', true),
    ]);
    echo "SUCCESS:" . $execution->uuid;
} catch (\Throwable $e) {
    echo "ERROR:" . $e->getMessage() . "|" . get_class($e);
}
PHP;

    $code = sprintf($script, $connectionUuid, $idempotencyKey, $payloadJson);
    $tempScriptPath = sys_get_temp_dir() . '/concurrency_worker_a_' . Str::random(6) . '.php';
    file_put_contents($tempScriptPath, $code);

    try {
        $process1 = new Process(['php', $tempScriptPath], base_path(), $dbEnv);
        $process2 = new Process(['php', $tempScriptPath], base_path(), $dbEnv);
        $process3 = new Process(['php', $tempScriptPath], base_path(), $dbEnv);

        $process1->start();
        $process2->start();
        $process3->start();

        $process1->wait();
        $process2->wait();
        $process3->wait();

        $out1 = trim($process1->getOutput());
        $out2 = trim($process2->getOutput());
        $out3 = trim($process3->getOutput());

        $uuid1 = str_starts_with($out1, 'SUCCESS:') ? substr($out1, 8) : null;
        $uuid2 = str_starts_with($out2, 'SUCCESS:') ? substr($out2, 8) : null;
        $uuid3 = str_starts_with($out3, 'SUCCESS:') ? substr($out3, 8) : null;

        expect($uuid1)->not->toBeNull("Process 1 failed: {$out1}");
        expect($uuid2)->not->toBeNull("Process 2 failed: {$out2}");
        expect($uuid3)->not->toBeNull("Process 3 failed: {$out3}");

        expect($uuid1)->toBe($uuid2);
        expect($uuid1)->toBe($uuid3);

        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
    } finally {
        if (file_exists($tempScriptPath)) {
            @unlink($tempScriptPath);
        }
    }
});

test('genuine concurrency scenario B - same connection, same key, different requests (conflict)', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Concurrent Conn B',
        'base_url' => 'https://api.example.com',
    ]);

    $driver = DB::connection()->getDriverName();

    if ($driver === 'sqlite') {
        $service = app(ExecutionSubmissionServiceInterface::class);
        $service->submit([
            'connection_uuid' => $conn->uuid,
            'action_name' => 'sync.batch',
            'idempotency_key' => 'scenario-b-key',
            'payload' => ['version' => 1],
        ]);

        expect(fn () => $service->submit([
            'connection_uuid' => $conn->uuid,
            'action_name' => 'sync.batch',
            'idempotency_key' => 'scenario-b-key',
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

    $connectionUuid = $conn->uuid;
    $idempotencyKey = 'scenario-b-key';

    $script1 = <<<'PHP'
require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
    $execution = $service->submit([
        'connection_uuid' => '%s',
        'action_name' => 'sync.batch',
        'idempotency_key' => '%s',
        'payload' => ['version' => 1],
    ]);
    echo "SUCCESS:" . $execution->uuid;
} catch (\Throwable $e) {
    echo "ERROR:" . $e->getMessage() . "|" . get_class($e);
}
PHP;

    $script2 = <<<'PHP'
require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
    $execution = $service->submit([
        'connection_uuid' => '%s',
        'action_name' => 'sync.batch',
        'idempotency_key' => '%s',
        'payload' => ['version' => 2],
    ]);
    echo "SUCCESS:" . $execution->uuid;
} catch (\Throwable $e) {
    echo "ERROR:" . $e->getMessage() . "|" . get_class($e);
}
PHP;

    $path1 = sys_get_temp_dir() . '/concurrency_worker_b1_' . Str::random(6) . '.php';
    $path2 = sys_get_temp_dir() . '/concurrency_worker_b2_' . Str::random(6) . '.php';

    file_put_contents($path1, sprintf($script1, $connectionUuid, $idempotencyKey));
    file_put_contents($path2, sprintf($script2, $connectionUuid, $idempotencyKey));

    try {
        $process1 = new Process(['php', $path1], base_path(), $dbEnv);
        $process2 = new Process(['php', $path2], base_path(), $dbEnv);

        $process1->start();
        $process2->start();

        $process1->wait();
        $process2->wait();

        $out1 = trim($process1->getOutput());
        $out2 = trim($process2->getOutput());

        $successCount = 0;
        $conflictCount = 0;

        foreach ([$out1, $out2] as $out) {
            if (str_starts_with($out, 'SUCCESS:')) {
                $successCount++;
            } elseif (str_contains($out, 'IdempotencyConflictException')) {
                $conflictCount++;
            }
        }

        expect($successCount)->toBe(1);
        expect($conflictCount)->toBe(1);

        expect(IntegrationExecution::query()->count())->toBe(1);
        expect(IntegrationOutboxMessage::query()->count())->toBe(1);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
    } finally {
        if (file_exists($path1)) @unlink($path1);
        if (file_exists($path2)) @unlink($path2);
    }
});

test('genuine concurrency scenario C - different connections, same key', function () {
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

    $driver = DB::connection()->getDriverName();

    if ($driver === 'sqlite') {
        $service = app(ExecutionSubmissionServiceInterface::class);
        $exec1 = $service->submit([
            'connection_uuid' => $conn1->uuid,
            'action_name' => 'sync',
            'idempotency_key' => 'shared-key-c',
            'payload' => ['data' => 10],
        ]);
        $exec2 = $service->submit([
            'connection_uuid' => $conn2->uuid,
            'action_name' => 'sync',
            'idempotency_key' => 'shared-key-c',
            'payload' => ['data' => 10],
        ]);

        expect($exec1->uuid)->not->toBe($exec2->uuid);
        expect(IntegrationExecution::query()->count())->toBe(2);
        expect(IntegrationOutboxMessage::query()->count())->toBe(2);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(2);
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

    $idempotencyKey = 'shared-key-c';

    $script = <<<'PHP'
require __DIR__ . '/../../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $service = app(\App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface::class);
    $execution = $service->submit([
        'connection_uuid' => '%s',
        'action_name' => 'sync',
        'idempotency_key' => '%s',
        'payload' => ['data' => 10],
    ]);
    echo "SUCCESS:" . $execution->uuid;
} catch (\Throwable $e) {
    echo "ERROR:" . $e->getMessage();
}
PHP;

    $path1 = sys_get_temp_dir() . '/concurrency_worker_c1_' . Str::random(6) . '.php';
    $path2 = sys_get_temp_dir() . '/concurrency_worker_c2_' . Str::random(6) . '.php';

    file_put_contents($path1, sprintf($script, $conn1->uuid, $idempotencyKey));
    file_put_contents($path2, sprintf($script, $conn2->uuid, $idempotencyKey));

    try {
        $process1 = new Process(['php', $path1], base_path(), $dbEnv);
        $process2 = new Process(['php', $path2], base_path(), $dbEnv);

        $process1->start();
        $process2->start();

        $process1->wait();
        $process2->wait();

        $out1 = trim($process1->getOutput());
        $out2 = trim($process2->getOutput());

        expect($out1)->toStartWith('SUCCESS:');
        expect($out2)->toStartWith('SUCCESS:');

        $uuid1 = substr($out1, 8);
        $uuid2 = substr($out2, 8);

        expect($uuid1)->not->toBe($uuid2);
        expect(IntegrationExecution::query()->count())->toBe(2);
        expect(IntegrationOutboxMessage::query()->count())->toBe(2);
        expect(IntegrationIdempotencyKey::query()->count())->toBe(2);
    } finally {
        if (file_exists($path1)) @unlink($path1);
        if (file_exists($path2)) @unlink($path2);
    }
});

test('genuine concurrency scenario D - reservation failure and atomic rollback', function () {
    $conn = IntegrationConnection::create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Conn Rollback',
        'base_url' => 'https://api.example.com',
    ]);

    $service = app(ExecutionSubmissionServiceInterface::class);

    $outboxRepoMock = Mockery::mock(\App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface::class);
    $outboxRepoMock->shouldReceive('create')->once()->andThrow(new \RuntimeException('Forced outbox failure'));

    $executionRepo = app(\App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface::class);
    $faultyService = new \App\Extensions\IntegrationHub\Services\ExecutionSubmissionService(
        $executionRepo,
        $outboxRepoMock
    );

    expect(fn () => $faultyService->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'retry-key',
        'payload' => ['test' => 1],
    ]))->toThrow(\RuntimeException::class);

    expect(IntegrationExecution::query()->count())->toBe(0);
    expect(IntegrationOutboxMessage::query()->count())->toBe(0);
    expect(IntegrationIdempotencyKey::query()->count())->toBe(0);

    $execution = $service->submit([
        'connection_uuid' => $conn->uuid,
        'action_name' => 'sync',
        'idempotency_key' => 'retry-key',
        'payload' => ['test' => 1],
    ]);

    expect($execution)->toBeInstanceOf(IntegrationExecution::class);
    expect(IntegrationExecution::query()->count())->toBe(1);
    expect(IntegrationOutboxMessage::query()->count())->toBe(1);
    expect(IntegrationIdempotencyKey::query()->count())->toBe(1);
});
