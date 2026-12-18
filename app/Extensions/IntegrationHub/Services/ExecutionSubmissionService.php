<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface;
use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class ExecutionSubmissionService implements ExecutionSubmissionServiceInterface
{
    public function __construct(
        private readonly IntegrationExecutionRepositoryInterface $executionRepository,
        private readonly IntegrationOutboxMessageRepositoryInterface $outboxMessageRepository
    ) {
    }

    /**
     * Submit an execution within a caller-controlled database transaction,
     * ensuring the transactional outbox invariant: execution and outbox message
     * are committed together or rolled back atomically.
     */
    public function submit(array $data): IntegrationExecution
    {
        if (empty($data['connection_uuid'])) {
            throw new InvalidArgumentException('Connection UUID is required for execution submission.');
        }

        if (empty($data['action_name'])) {
            throw new InvalidArgumentException('Action name is required for execution submission.');
        }

        return DB::transaction(function () use ($data) {
            $executionUuid = (string) Str::uuid();
            $outboxUuid = (string) Str::uuid();
            $actionVersion = $data['action_version'] ?? '1.0';

            // 1. Create execution record with pending status and no timestamps
            $execution = $this->executionRepository->create([
                'uuid' => $executionUuid,
                'connection_uuid' => $data['connection_uuid'],
                'action_name' => $data['action_name'],
                'action_version' => $actionVersion,
                'status' => ExecutionStatus::Pending->value,
                'payload' => $data['payload'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'deadline_at' => $data['deadline_at'] ?? null,
            ]);

            // 2. Create corresponding transactional outbox message
            $this->outboxMessageRepository->create([
                'uuid' => $outboxUuid,
                'execution_uuid' => $executionUuid,
                'status' => 'pending',
                'available_at' => now(),
                'attempt_count' => 0,
                'payload' => [
                    'execution_uuid' => $executionUuid,
                    'connection_uuid' => $execution->connection_uuid,
                    'action_name' => $execution->action_name,
                    'action_version' => $execution->action_version,
                ],
            ]);

            return $execution;
        });
    }
}
