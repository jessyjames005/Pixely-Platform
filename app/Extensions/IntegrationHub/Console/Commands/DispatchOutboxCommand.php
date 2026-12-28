<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Console\Commands;

use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use Illuminate\Console\Command;
use Throwable;

final class DispatchOutboxCommand extends Command
{
    protected $signature = 'integration-hub:dispatch-outbox
                            {--once : Process a single batch and exit}
                            {--limit=50 : Maximum number of messages per batch}
                            {--sleep=1 : Delay in seconds between cycles in continuous mode}';

    protected $description = 'Dispatch pending integration outbox messages';

    public function handle(OutboxDispatcherServiceInterface $dispatcher): int
    {
        $once = (bool) $this->option('once');
        $limit = (int) $this->option('limit');
        $sleep = (int) $this->option('sleep');

        $workerToken = (string) \Illuminate\Support\Str::uuid();

        do {
            try {
                // Recover expired leases first
                $recovered = $dispatcher->recoverExpiredLeases();
                if ($recovered > 0) {
                    $this->info("Recovered [{$recovered}] expired outbox leases.");
                }

                $messages = $dispatcher->claimBatch($limit, $workerToken);

                if ($messages->isEmpty()) {
                    if ($once) {
                        return self::SUCCESS;
                    }
                    sleep($sleep);
                    continue;
                }

                $this->info(sprintf('Claimed [%d] outbox messages for dispatch.', $messages->count()));

                foreach ($messages as $message) {
                    try {
                        $success = $dispatcher->dispatch($message, $workerToken);
                        if ($success) {
                            $this->line(sprintf('Outbox message [%s] successfully published.', $message->uuid));
                        } else {
                            $this->warn(sprintf('Outbox message [%s] failed or rescheduled.', $message->uuid));
                        }
                    } catch (Throwable $e) {
                        $this->error(sprintf('Exception dispatching outbox message [%s]: %s', $message->uuid, $e->getMessage()));
                    }
                }

                if ($once) {
                    return self::SUCCESS;
                }
            } catch (Throwable $e) {
                $this->error('Outbox dispatcher iteration error: ' . $e->getMessage());
                if ($once) {
                    return self::FAILURE;
                }
                sleep($sleep);
            }
        } while (true);
    }
}
