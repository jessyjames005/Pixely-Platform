<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Contracts\ExecutionLifecycleServiceInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface;
use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Exceptions\InvalidExecutionTransitionException;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Services\Concerns\RunsLockedTransactions;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ExecutionLifecycleService implements ExecutionLifecycleServiceInterface
{
    use RunsLockedTransactions;

    private const ALLOWED_TRANSITIONS = [
        'pending' => ['queued', 'cancelled'],
        'queued' => ['running', 'cancelled'],
        'running' => ['succeeded', 'retrying', 'failed', 'timed_out', 'cancelled'],
        'retrying' => ['queued', 'failed', 'timed_out', 'cancelled'],
        'succeeded' => [],
        'failed' => [],
        'timed_out' => [],
        'cancelled' => [],
    ];

    public function __construct(
        private readonly IntegrationExecutionRepositoryInterface $executionRepository
    ) {
    }

    public function canTransition(
        ExecutionStatus|string $fromStatus,
        ExecutionStatus|string $toStatus
    ): bool {
        $from = $fromStatus instanceof ExecutionStatus ? $fromStatus->value : strtolower(trim((string) $fromStatus));
        $to = $toStatus instanceof ExecutionStatus ? $toStatus->value : strtolower(trim((string) $toStatus));

        if (!isset(self::ALLOWED_TRANSITIONS[$from])) {
            return false;
        }

        return in_array($to, self::ALLOWED_TRANSITIONS[$from], true);
    }

    public function transition(
        IntegrationExecution|string $execution,
        ExecutionStatus|string $targetStatus,
        ?string $cancellationReason = null,
        array $additionalAttributes = []
    ): IntegrationExecution {
        $uuid = $execution instanceof IntegrationExecution ? $execution->uuid : $execution;
        $target = $targetStatus instanceof ExecutionStatus ? $targetStatus : ExecutionStatus::from($targetStatus);

        return $this->lockedTransaction(function () use ($uuid, $target, $cancellationReason, $additionalAttributes) {
            // Fetch execution with row lock for concurrency protection where supported
            $execution = IntegrationExecution::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->first();

            if ($execution === null) {
                throw new InvalidArgumentException("Integration execution [{$uuid}] not found.");
            }

            $currentStatus = $execution->status;

            if (!$this->canTransition($currentStatus, $target->value)) {
                throw new InvalidExecutionTransitionException($currentStatus, $target->value, $uuid);
            }

            $attributes = array_merge($additionalAttributes, [
                'status' => $target->value,
            ]);

            $now = now();

            // Lifecycle timestamp management (preserving existing timestamps if already set)
            if ($target === ExecutionStatus::Running && $execution->started_at === null) {
                $attributes['started_at'] = $now;
            }

            if ($target === ExecutionStatus::Succeeded && $execution->completed_at === null) {
                $attributes['completed_at'] = $now;
            }

            if (in_array($target, [ExecutionStatus::Failed, ExecutionStatus::TimedOut], true) && $execution->failed_at === null) {
                $attributes['failed_at'] = $now;
            }

            if ($target === ExecutionStatus::Cancelled) {
                if ($execution->cancelled_at === null) {
                    $attributes['cancelled_at'] = $now;
                }
                if ($cancellationReason !== null) {
                    $attributes['cancellation_reason'] = $cancellationReason;
                }
            }

            $updated = $this->executionRepository->update($execution, $attributes);

            if ($target->isTerminal()) {
                $this->closeIdempotencyKeys($uuid, $target, $now);
            }

            return $updated;
        });
    }

    /**
     * Settle the idempotency record in the same transaction as the execution.
     * Resubmitting the key still returns the original execution.
     */
    private function closeIdempotencyKeys(string $executionUuid, ExecutionStatus $status, DateTimeInterface $now): void
    {
        DB::table('integration_idempotency_keys')
            ->where('execution_uuid', $executionUuid)
            ->update([
                'status' => $status === ExecutionStatus::Succeeded ? 'completed' : 'failed',
                'completed_at' => $now,
                'updated_at' => $now,
            ]);
    }
}
