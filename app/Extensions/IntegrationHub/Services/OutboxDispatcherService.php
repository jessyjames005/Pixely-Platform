<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Contracts\ExecutionLifecycleServiceInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionCurrentAttemptRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationConnectionRef;
use Throwable;

final class OutboxDispatcherService implements OutboxDispatcherServiceInterface
{
    private const MAX_ATTEMPTS = 5;
    private const LEASE_MINUTES = 5;
    private const MAX_BACKOFF_SECONDS = 3600; // 1 hour

    public function __construct(
        private readonly IntegrationOutboxMessageRepositoryInterface $outboxRepository,
        private readonly ExecutionLifecycleServiceInterface $lifecycleService,
        private readonly IntegrationExecutionAttemptRepositoryInterface $attemptRepository,
        private readonly IntegrationExecutionCurrentAttemptRepositoryInterface $currentAttemptRepository,
        private readonly IntegrationHubClient $hubClient
    ) {}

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
                    ->lockForUpdate()
                    ->skipLocked()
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

        if ($driver === 'sqlite') {
            return DB::transaction($callback, 3);
        }

        return DB::transaction($callback);
    }

    public function dispatch(IntegrationOutboxMessage $message, string $workerToken): bool
    {
        // 1. Verify lease ownership & fencing
        if ($message->status !== 'running' || $message->relay_token !== $workerToken || ($message->relay_expires_at && $message->relay_expires_at->isPast())) {
            return false;
        }

        $execution = $message->execution;
        $now = now();

        // 2. Transition execution to running if pending/queued/retrying
        if ($execution && in_array($execution->status, ['pending', 'queued', 'retrying'], true)) {
            try {
                $this->lifecycleService->transition($execution, ExecutionStatus::Running);
            } catch (Throwable) {
                $this->outboxRepository->update($message, [
                    'status' => 'failed',
                    'relay_token' => null,
                    'relay_expires_at' => null,
                ]);
                return false;
            }
        }

        // 3. Create execution attempt
        $attemptNumber = $message->attempt_count + 1;
        $attemptUuid = (string) Str::uuid();
        $attempt = null;

        if ($execution) {
            $attempt = $this->attemptRepository->create([
                'uuid' => $attemptUuid,
                'execution_uuid' => $execution->uuid,
                'attempt_number' => $attemptNumber,
                'status' => 'running',
                'started_at' => $now,
            ]);
            $this->currentAttemptRepository->upsertPointer($execution->uuid, $attemptUuid);
        }

        // 4. Execute HTTP dispatch
        $payload = $message->payload ?? [];
        $connectionUuid = $payload['connection_uuid'] ?? $execution?->connection_uuid;
        $actionName = $payload['action_name'] ?? $execution?->action_name ?? 'default';
        $actionVersion = $payload['action_version'] ?? $execution?->action_version ?? '1.0';
        $requestPayload = $payload['payload'] ?? [];

        $request = new IntegrationRequest(
            connection: new IntegrationConnectionRef((string) $connectionUuid),
            action: $actionName,
            version: $actionVersion,
            payload: $requestPayload
        );

        $dispatchResult = null;
        $dispatchError = null;

        try {
            $dispatchResult = $this->hubClient->dispatch($request);
        } catch (Throwable $e) {
            $dispatchError = $e->getMessage();
        }

        $finishedAt = now();

        // Re-verify lease before recording completion
        $currentMessage = $this->outboxRepository->findByUuid($message->uuid);
        if (!$currentMessage || $currentMessage->relay_token !== $workerToken) {
            return false;
        }

        if ($dispatchResult && $dispatchResult->isSuccess()) {
            $this->outboxRepository->update($message, [
                'status' => 'published',
                'relay_token' => null,
                'relay_expires_at' => null,
                'attempt_count' => $attemptNumber,
                'published_at' => $finishedAt,
            ]);

            if ($execution) {
                if ($attempt) {
                    $this->attemptRepository->update($attempt, [
                        'status' => 'succeeded',
                        'completed_at' => $finishedAt,
                        'response_payload' => $dispatchResult->data ?? [],
                    ]);
                }
                $this->lifecycleService->transition($execution, ExecutionStatus::Succeeded);
            }
            return true;
        }

        // Failure handling & Retry policy
        $errorMessage = $dispatchError ?? ($dispatchResult?->error?->message ?? 'Unknown dispatch failure');
        $errorCode = $dispatchResult?->error?->code;
        $isRetryable = true;

        if ($errorCode && in_array((int) $errorCode, [400, 401, 403, 404, 422], true)) {
            $isRetryable = false;
        }

        if ($attemptNumber >= self::MAX_ATTEMPTS || !$isRetryable) {
            $this->outboxRepository->update($message, [
                'status' => 'failed',
                'relay_token' => null,
                'relay_expires_at' => null,
                'attempt_count' => $attemptNumber,
            ]);

            if ($execution) {
                if ($attempt) {
                    $this->attemptRepository->update($attempt, [
                        'status' => 'failed',
                        'failed_at' => $finishedAt,
                        'error_message' => $errorMessage,
                    ]);
                }
                $this->lifecycleService->transition($execution, ExecutionStatus::Failed);
            }
            return false;
        }

        // Calculate backoff with Retry-After support & 1-hour cap
        $retryAfterHeader = null;
        if ($dispatchResult && method_exists($dispatchResult, 'meta') && isset($dispatchResult->meta['retry_after'])) {
            $retryAfterHeader = (int) $dispatchResult->meta['retry_after'];
        }

        $backoffSeconds = $retryAfterHeader !== null && $retryAfterHeader > 0
            ? $retryAfterHeader
            : (50 * $attemptNumber);

        $backoffSeconds = min($backoffSeconds, self::MAX_BACKOFF_SECONDS);
        $nextAvailable = now()->addSeconds($backoffSeconds);

        $this->outboxRepository->update($message, [
            'status' => 'retrying',
            'relay_token' => null,
            'relay_expires_at' => null,
            'attempt_count' => $attemptNumber,
            'available_at' => $nextAvailable,
        ]);

        if ($execution) {
            if ($attempt) {
                $this->attemptRepository->update($attempt, [
                    'status' => 'failed',
                    'failed_at' => $finishedAt,
                    'error_message' => $errorMessage,
                ]);
            }
            $this->lifecycleService->transition($execution, ExecutionStatus::Retrying);
        }

        return false;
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
