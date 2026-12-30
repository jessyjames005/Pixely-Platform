<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Contracts\ExecutionLifecycleServiceInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionCurrentAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationExecutionAttempt;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDispatchResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationError;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;
use Throwable;

final class OutboxDispatcherService implements OutboxDispatcherServiceInterface
{
    private const MAX_ATTEMPTS = 5;
    private const TRANSACTION_ATTEMPTS = 5;
    private const LEASE_MINUTES = 5;
    private const MAX_BACKOFF_SECONDS = 3600; // 1 hour

    public function __construct(
        private readonly IntegrationOutboxMessageRepositoryInterface $outboxRepository,
        private readonly ExecutionLifecycleServiceInterface $lifecycleService,
        private readonly IntegrationExecutionAttemptRepositoryInterface $attemptRepository,
        private readonly IntegrationExecutionCurrentAttemptRepositoryInterface $currentAttemptRepository,
        private readonly IntegrationHubClient $hubClient
    ) {
    }

    public function claimBatch(int $limit = 10, ?string $workerToken = null): Collection
    {
        $token = $workerToken ?? (string) Str::uuid();
        $now = now();
        $driver = DB::connection()->getDriverName();

        $callback = function () use ($limit, $token, $now, $driver) {
            $query = IntegrationOutboxMessage::query()
                ->whereIn('status', ['pending', 'retrying'])
                ->where('available_at', '<=', $now);

            if ($driver === 'mysql') {
                $messages = $query->orderBy('available_at')
                    ->limit($limit)
                    ->lock('for update skip locked')
                    ->get();
            } else {
                $messages = $query->orderBy('available_at')
                    ->limit($limit)
                    ->get();
            }

            $claimed = collect();

            foreach ($messages as $msg) {
                $updated = IntegrationOutboxMessage::query()
                    ->where('uuid', $msg->uuid)
                    ->whereIn('status', ['pending', 'retrying'])
                    ->update([
                        'status' => 'running',
                        'relay_token' => $token,
                        'relay_expires_at' => $now->copy()->addMinutes(self::LEASE_MINUTES),
                    ]);

                if ($updated > 0) {
                    $fresh = $this->outboxRepository->findByUuid($msg->uuid);
                    if ($fresh) {
                        $claimed->push($fresh);
                    }
                }
            }

            return $claimed;
        };

        return $this->transaction($callback);
    }

    /**
     * Publish a claimed message. State changes happen in two short transactions
     * around the HTTP call, both fenced by the worker token.
     */
    public function dispatch(IntegrationOutboxMessage $message, string $workerToken): bool
    {
        $context = $this->transaction(fn (): ?array => $this->prepare($message->uuid, $workerToken));

        if ($context === null) {
            return false;
        }

        [$request, $attemptId, $messageAttempt] = $context;
        $result = null;

        try {
            $result = $this->hubClient->dispatch($request);
            $error = $result->isAccepted() ? null : $result->getError();
        } catch (Throwable $e) {
            // The exception message may carry sensitive data: keep the class only.
            $error = new IntegrationError(code: 'DISPATCH_EXCEPTION', message: 'Dispatch raised ' . $e::class . '.');
        }

        return $this->transaction(
            fn (): bool => $this->finalize($message->uuid, $workerToken, $attemptId, $messageAttempt, $result, $error)
        );
    }

    /**
     * Check the lease, move the execution to running and open an attempt.
     *
     * @return array{0: IntegrationRequest, 1: int|null, 2: int}|null Null when nothing must be sent.
     */
    private function prepare(string $uuid, string $workerToken): ?array
    {
        $message = $this->lockOwnedMessage($uuid, $workerToken);

        if ($message === null || $message->relay_expires_at === null || $message->relay_expires_at->isPast()) {
            return null;
        }

        $execution = $message->execution_uuid === null ? null : IntegrationExecution::query()
            ->where('uuid', $message->execution_uuid)
            ->lockForUpdate()
            ->first();

        if ($execution !== null && ExecutionStatus::from($execution->status)->isTerminal()) {
            $this->closeMessage($message, 'failed');

            return null;
        }

        $payload = $message->payload ?? [];
        $connectionUuid = (string) ($payload['connection_uuid'] ?? $execution->connection_uuid ?? '');

        if ($execution !== null) {
            if (in_array($execution->status, ['pending', 'retrying'], true)) {
                $execution = $this->lifecycleService->transition($execution, ExecutionStatus::Queued);
            }
            if ($execution->status === 'queued') {
                $execution = $this->lifecycleService->transition($execution, ExecutionStatus::Running);
            }
            // Attempts left open by a crashed worker are closed before a new one starts.
            $this->closeAbandonedAttempts($execution->uuid);

            if ($execution->deadline_at !== null && $execution->deadline_at->isPast()) {
                $this->closeMessage($message, 'failed');
                $this->lifecycleService->transition($execution, ExecutionStatus::TimedOut);

                return null;
            }
        }

        $messageAttempt = $message->attempt_count + 1;

        // Attempts are counted before the call, so a crashing message cannot loop forever.
        if ($messageAttempt > self::MAX_ATTEMPTS || $connectionUuid === '') {
            $this->closeMessage($message, 'failed');
            if ($execution !== null) {
                $this->lifecycleService->transition($execution, ExecutionStatus::Failed);
            }

            return null;
        }

        $this->outboxRepository->update($message, [
            'attempt_count' => $messageAttempt,
            'relay_expires_at' => now()->addMinutes(self::LEASE_MINUTES),
        ]);

        $attemptId = null;

        if ($execution !== null) {
            $attemptId = 1 + (int) $this->attemptRepository->getByExecutionUuid($execution->uuid)->max('id');
            $this->attemptRepository->create([
                'execution_uuid' => $execution->uuid,
                'id' => $attemptId,
                'status' => 'running',
                'lease_token' => $workerToken,
                'lease_expires_at' => now()->addMinutes(self::LEASE_MINUTES),
                'started_at' => now(),
            ]);
            $this->currentAttemptRepository->upsert([
                'execution_uuid' => $execution->uuid,
                'attempt_id' => $attemptId,
            ]);
        }

        // Execution payload keys read by the connector: method, headers, query, payload.
        $parameters = $payload['payload'] ?? $execution->payload ?? [];
        $provider = IntegrationConnection::query()->where('uuid', $connectionUuid)->value('connector_type');
        $correlationId = $execution->uuid ?? $message->uuid;

        $request = new IntegrationRequest(
            correlationId: Str::isUuid($correlationId, 4) ? $correlationId : (string) Str::uuid(),
            connection: new ConnectionReference($connectionUuid, (string) ($provider ?: 'http_rest')),
            action: new IntegrationAction(
                actionName: (string) ($payload['action_name'] ?? $execution->action_name ?? 'default'),
                version: (string) ($payload['action_version'] ?? $execution->action_version ?? '1.0'),
                parameters: $parameters,
            ),
            payload: $parameters,
        );

        return [$request, $attemptId, $messageAttempt];
    }

    /** Record the outcome, unless another worker took the message over. */
    private function finalize(
        string $uuid,
        string $workerToken,
        ?int $attemptId,
        int $messageAttempt,
        ?IntegrationDispatchResult $result,
        ?IntegrationError $error
    ): bool {
        $message = $this->lockOwnedMessage($uuid, $workerToken);

        if ($message === null) {
            return false;
        }

        $execution = $message->execution_uuid === null ? null : IntegrationExecution::query()
            ->where('uuid', $message->execution_uuid)
            ->lockForUpdate()
            ->first();

        // The execution may have been cancelled while the request was in flight.
        $isOpen = $execution !== null && ! ExecutionStatus::from($execution->status)->isTerminal();
        $attempt = $execution === null || $attemptId === null
            ? null
            : $this->attemptRepository->findByExecutionAndId($execution->uuid, $attemptId);

        if ($error === null) {
            $metadata = $result->getExecutionReference()->metadata ?? [];
            // Response headers are not persisted: they may hold cookies or tokens.
            $data = array_intersect_key($metadata, array_flip(['status', 'body']));

            $this->closeMessage($message, 'published', ['published_at' => now()]);

            if ($attempt !== null) {
                $this->attemptRepository->update($attempt, [
                    'status' => 'succeeded',
                    'result' => json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE),
                    'completed_at' => now(),
                ]);
            }
            if ($isOpen) {
                $this->lifecycleService->transition($execution, ExecutionStatus::Succeeded, null, ['result' => $data]);
            }

            return true;
        }

        // Error messages may quote the remote response body: persist the code only.
        $failure = ['code' => $error->code];

        if ($attempt !== null) {
            $this->attemptRepository->update($attempt, [
                'status' => 'failed',
                'error' => json_encode($failure),
                'failed_at' => now(),
            ]);
        }

        if (! $isOpen && $execution !== null) {
            $this->closeMessage($message, 'failed');

            return false;
        }

        if ($messageAttempt >= self::MAX_ATTEMPTS || ! $this->isRetryable($error->code)) {
            $this->closeMessage($message, 'failed');
            if ($execution !== null) {
                $this->lifecycleService->transition($execution, ExecutionStatus::Failed, null, ['error' => $failure]);
            }

            return false;
        }

        $retryAfter = (int) ($result?->getMetadata()['retry_after'] ?? 0);
        $delay = min($retryAfter > 0 ? $retryAfter : 50 * $messageAttempt, self::MAX_BACKOFF_SECONDS);

        $this->closeMessage($message, 'retrying', ['available_at' => now()->addSeconds($delay)]);

        if ($execution !== null) {
            $this->lifecycleService->transition($execution, ExecutionStatus::Retrying, null, ['error' => $failure]);
        }

        return false;
    }

    /**
     * Run a claim or fencing transaction, retried on deadlocks and lock conflicts.
     *
     * SQLite ignores row locks, and a deferred transaction that reads before it
     * writes fails at once with "database is locked" when another process wrote
     * in between. A first statement that writes nothing takes the write lock up
     * front, so concurrent workers wait for each other instead.
     */
    private function transaction(Closure $callback): mixed
    {
        return DB::transaction(function () use ($callback): mixed {
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::table('integration_outbox_messages')->whereRaw('0 = 1')->update(['status' => 'pending']);
            }

            return $callback();
        }, self::TRANSACTION_ATTEMPTS);
    }

    /** Lock the message only if this worker still owns it. */
    private function lockOwnedMessage(string $uuid, string $workerToken): ?IntegrationOutboxMessage
    {
        return IntegrationOutboxMessage::query()
            ->where('uuid', $uuid)
            ->where('status', 'running')
            ->where('relay_token', $workerToken)
            ->lockForUpdate()
            ->first();
    }

    /** Release the lease and set the message status. */
    private function closeMessage(IntegrationOutboxMessage $message, string $status, array $attributes = []): void
    {
        $this->outboxRepository->update($message, array_merge($attributes, [
            'status' => $status,
            'relay_token' => null,
            'relay_expires_at' => null,
        ]));
    }

    private function closeAbandonedAttempts(string $executionUuid): void
    {
        /** @var IntegrationExecutionAttempt $attempt */
        foreach ($this->attemptRepository->getByExecutionUuid($executionUuid)->where('status', 'running') as $attempt) {
            $this->attemptRepository->update($attempt, [
                'status' => 'failed',
                'error' => json_encode(['code' => 'LEASE_EXPIRED']),
                'failed_at' => now(),
            ]);
        }
    }

    /** Network failures, 408, 429 and 5xx are transient; everything else is final. */
    private function isRetryable(string $code): bool
    {
        if (preg_match('/^HTTP_ERROR_(\d{3})$/', $code, $matches) === 1) {
            $status = (int) $matches[1];

            return $status === 408 || $status === 429 || $status >= 500;
        }

        return in_array($code, ['NETWORK_EXCEPTION', 'DISPATCH_EXCEPTION'], true);
    }

    public function recoverExpiredLeases(): int
    {
        $now = now();
        $expired = IntegrationOutboxMessage::query()
            ->where('status', 'running')
            ->where('relay_expires_at', '<', $now)
            ->get();

        $count = 0;
        foreach ($expired as $msg) {
            $status = $msg->attempt_count > 0 ? 'retrying' : 'pending';
            $updated = IntegrationOutboxMessage::query()
                ->where('uuid', $msg->uuid)
                ->where('status', 'running')
                ->where('relay_token', $msg->relay_token)
                ->where('relay_expires_at', '<', $now)
                ->update([
                    'status' => $status,
                    'relay_token' => null,
                    'relay_expires_at' => null,
                ]);
            if ($updated > 0) {
                $count++;
            }
        }

        return $count;
    }
}
