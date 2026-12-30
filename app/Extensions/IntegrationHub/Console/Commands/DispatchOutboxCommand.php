<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Console\Commands;

use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

/**
 * Outbox worker.
 *
 * Orchestration only: claim, dispatch, retry and fencing rules belong to
 * the OutboxDispatcherService.
 *
 * Exception messages are never printed nor logged: they may carry URLs,
 * credentials, payloads or SQL bindings (including the fencing token).
 */
final class DispatchOutboxCommand extends Command
{
    /** Upper bound of the pause applied after consecutive failures. */
    private const MAX_ERROR_BACKOFF_SECONDS = 60;

    protected $signature = 'integration-hub:dispatch-outbox
                            {--once : Process a single batch and exit}
                            {--limit=50 : Maximum number of messages per batch}
                            {--sleep=1 : Delay in seconds between cycles in continuous mode}';

    protected $description = 'Dispatch pending integration outbox messages';

    /** Set by a termination signal. */
    private bool $shouldStop = false;

    public function handle(OutboxDispatcherServiceInterface $dispatcher): int
    {
        $limit = $this->integerOption('limit', 1);
        $sleep = $this->integerOption('sleep', 0);

        if ($limit === null || $sleep === null) {
            return self::INVALID;
        }

        $this->shouldStop = false;

        // No-op on platforms without the pcntl extension.
        $this->trap(
            static fn (): array => [SIGTERM, SIGINT, SIGQUIT],
            function (): void {
                $this->shouldStop = true;
            },
        );

        $once = (bool) $this->option('once');
        $failures = 0;

        while (! $this->shouldStop) {
            $claimed = 0;
            $failed = false;

            try {
                $claimed = $this->runBatch($dispatcher, $limit, $failed);
            } catch (Throwable $e) {
                $failed = true;
                $this->report('Outbox dispatcher cycle failed.', $e);
            }

            if ($once) {
                return $failed ? self::FAILURE : self::SUCCESS;
            }

            if ($failed) {
                // Exponential backoff so a broken dependency is not hammered.
                $failures++;
                $this->pause(min(
                    self::MAX_ERROR_BACKOFF_SECONDS,
                    max(1, $sleep) * (2 ** min($failures - 1, 6)),
                ));

                continue;
            }

            $failures = 0;

            // An empty queue always waits, even with --sleep=0, to avoid a busy loop.
            if ($claimed === 0) {
                $this->pause(max(1, $sleep));
            } else {
                $this->pause($sleep);
            }
        }

        $this->info('Outbox dispatcher stopped.');

        return self::SUCCESS;
    }

    /**
     * Run one cycle. A failing message does not stop the rest of the batch.
     *
     * @param  bool  $failed  Set to true when at least one dispatch threw.
     * @return int Number of claimed messages.
     */
    private function runBatch(OutboxDispatcherServiceInterface $dispatcher, int $limit, bool &$failed): int
    {
        $recovered = $dispatcher->recoverExpiredLeases();

        if ($recovered > 0) {
            $this->info("Recovered [{$recovered}] expired outbox leases.");
        }

        if ($this->shouldStop) {
            return 0;
        }

        // One fencing token per batch.
        $workerToken = (string) Str::uuid();
        $messages = $dispatcher->claimBatch($limit, $workerToken);

        if ($messages->isEmpty()) {
            return 0;
        }

        $this->info(sprintf('Claimed [%d] outbox messages.', $messages->count()));

        foreach ($messages as $message) {
            // Unprocessed messages are recovered when their lease expires.
            if ($this->shouldStop) {
                break;
            }

            try {
                if ($dispatcher->dispatch($message, $workerToken)) {
                    $this->line("Outbox message [{$message->uuid}] published.");
                } else {
                    $this->warn("Outbox message [{$message->uuid}] not published.");
                }
            } catch (Throwable $e) {
                $failed = true;
                $this->report("Dispatch failed for outbox message [{$message->uuid}].", $e, $message->uuid);
            }
        }

        return $messages->count();
    }

    /** Wait in one-second steps so that a stop signal is honoured quickly. */
    private function pause(int $seconds): void
    {
        for ($i = 0; $i < $seconds && ! $this->shouldStop; $i++) {
            Sleep::for(1)->second();
        }
    }

    /** Parse an integer option, or print an error and return null. */
    private function integerOption(string $name, int $minimum): ?int
    {
        $value = filter_var($this->option($name), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimum],
        ]);

        if ($value === false) {
            $this->error("The --{$name} option must be an integer greater than or equal to {$minimum}.");

            return null;
        }

        return $value;
    }

    /** Report a failure using non-sensitive technical data only. */
    private function report(string $summary, Throwable $e, ?string $messageUuid = null): void
    {
        $context = array_filter([
            'outbox_message_uuid' => $messageUuid,
            'exception' => $e::class,
            'code' => (string) $e->getCode(),
            'location' => basename($e->getFile()) . ':' . $e->getLine(),
        ]);

        Log::error($summary, $context);
        $this->error("{$summary} ({$context['exception']} at {$context['location']})");
    }
}
