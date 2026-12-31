<?php

/**
 * Standalone outbox worker process used by OutboxMultiProcessTest.
 * Real services and database, faked HTTP transport.
 *
 * Usage: php outbox_worker.php <claim|drain|hold|submit> <shared dir> <worker id> <worker count>
 */

declare(strict_types=1);

use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

require __DIR__ . '/../../../vendor/autoload.php';

$app = require __DIR__ . '/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$app->register(IntegrationHubServiceProvider::class);

[, $mode, $dir, $id, $count] = $argv;

$waitFor = static function (callable $condition): void {
    $deadline = microtime(true) + 30;

    while (! $condition()) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Worker synchronisation timed out.');
        }
        usleep(10000);
        clearstatcache();
    }
};

Http::preventStrayRequests();
Http::fake(function (Request $request) use ($mode, $dir, $waitFor) {
    file_put_contents("{$dir}/sent.log", $request['marker'] . "\n", FILE_APPEND | LOCK_EX);

    if ($mode === 'hold') {
        touch("{$dir}/inflight");
        $waitFor(static fn (): bool => file_exists("{$dir}/release"));
    }

    return Http::response(['ok' => true]);
});

$dispatcher = $app->make(OutboxDispatcherServiceInterface::class);
$token = "worker-{$id}-" . getmypid();

// Start barrier: every worker hits the database at the same time.
touch("{$dir}/ready.{$id}");
$waitFor(static fn (): bool => count(glob("{$dir}/ready.*")) >= (int) $count);

$output = ['token' => $token, 'claimed' => [], 'results' => []];

// Submissions, deliberately without any retry of their own: one key shared by
// every worker, then a few keys owned by this worker.
if ($mode === 'submit') {
    $connection = IntegrationConnection::query()->value('uuid');
    $service = $app->make(ExecutionSubmissionServiceInterface::class);

    foreach (['shared', "own-{$id}-1", "own-{$id}-2", "own-{$id}-3", "own-{$id}-4"] as $key) {
        $output['results'][$key] = $service->submit([
            'connection_uuid' => $connection,
            'action_name' => 'items',
            'idempotency_key' => $key,
            'payload' => ['marker' => 'same'],
        ])->uuid;
    }

    echo json_encode($output);

    return;
}

do {
    $messages = $dispatcher->claimBatch($mode === 'claim' ? 10 : ($mode === 'hold' ? 1 : 3), $token);

    foreach ($messages as $message) {
        $output['claimed'][] = $message->uuid;

        if ($mode !== 'claim') {
            $output['results'][] = $dispatcher->dispatch($message, $token);
        }
    }
} while ($mode === 'drain' && $messages->isNotEmpty());

echo json_encode($output);
