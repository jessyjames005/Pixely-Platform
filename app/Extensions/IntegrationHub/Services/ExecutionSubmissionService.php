<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface;
use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Exceptions\IdempotencyConflictException;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use App\Extensions\IntegrationHub\Services\Concerns\RunsLockedTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class ExecutionSubmissionService implements ExecutionSubmissionServiceInterface
{
    use RunsLockedTransactions;

    public function __construct(
        private readonly IntegrationExecutionRepositoryInterface $executionRepository,
        private readonly IntegrationOutboxMessageRepositoryInterface $outboxMessageRepository
    ) {
    }

    /**
     * Submit an execution within a caller-controlled database transaction,
     * ensuring the transactional outbox invariant and optional opt-in idempotency reservation.
     */
    public function submit(array $data): IntegrationExecution
    {
        if (empty($data['connection_uuid'])) {
            throw new InvalidArgumentException('Connection UUID is required for execution submission.');
        }

        if (empty($data['action_name'])) {
            throw new InvalidArgumentException('Action name is required for execution submission.');
        }

        $idempotencyKey = $data['idempotency_key'] ?? null;

        if ($idempotencyKey === null || $idempotencyKey === '') {
            return $this->submitWithoutIdempotency($data);
        }

        return $this->submitWithIdempotency($data, (string) $idempotencyKey);
    }

    private function submitWithoutIdempotency(array $data): IntegrationExecution
    {
        return $this->lockedTransaction(fn (): IntegrationExecution => $this->createExecution($data, null));
    }

    /** Create the execution and its outbox message. Must run inside a transaction. */
    private function createExecution(array $data, ?string $idempotencyKey): IntegrationExecution
    {
        $execution = $this->executionRepository->create([
            'uuid' => (string) Str::uuid(),
            'connection_uuid' => $data['connection_uuid'],
            'action_name' => $data['action_name'],
            'action_version' => $data['action_version'] ?? '1.0',
            'status' => ExecutionStatus::Pending->value,
            'payload' => $data['payload'] ?? null,
            'idempotency_key' => $idempotencyKey,
            'deadline_at' => $data['deadline_at'] ?? null,
        ]);

        $this->outboxMessageRepository->create([
            'uuid' => (string) Str::uuid(),
            'execution_uuid' => $execution->uuid,
            'status' => 'pending',
            'available_at' => now(),
            'attempt_count' => 0,
            'payload' => [
                'execution_uuid' => $execution->uuid,
                'connection_uuid' => $execution->connection_uuid,
                'action_name' => $execution->action_name,
                'action_version' => $execution->action_version,
            ],
        ]);

        return $execution;
    }

    /**
     * The key is reserved before it is read. Locking a row that does not exist
     * yet would take a gap lock on MySQL, and concurrent inserts would deadlock.
     */
    private function submitWithIdempotency(array $data, string $idempotencyKey): IntegrationExecution
    {
        $payloadHash = self::generateFingerprint($data);

        return $this->lockedTransaction(function () use ($data, $idempotencyKey, $payloadHash): IntegrationExecution {
            $record = fn () => DB::table('integration_idempotency_keys')
                ->where('connection_uuid', $data['connection_uuid'])
                ->where('key', $idempotencyKey);

            // Insert the key, or lock the existing row without changing it.
            DB::table('integration_idempotency_keys')->upsert(
                [[
                    'connection_uuid' => $data['connection_uuid'],
                    'key' => $idempotencyKey,
                    'execution_uuid' => null,
                    'payload_hash' => $payloadHash,
                    'status' => 'processing',
                    'expires_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]],
                ['connection_uuid', 'key'],
                ['payload_hash' => DB::raw('integration_idempotency_keys.payload_hash')],
            );

            $existing = $record()->lockForUpdate()->first();

            if ($existing->payload_hash !== $payloadHash) {
                throw new IdempotencyConflictException($data['connection_uuid'], $idempotencyKey);
            }

            if ($existing->execution_uuid !== null) {
                $execution = $this->executionRepository->findByUuid($existing->execution_uuid);
                if ($execution !== null) {
                    return $execution;
                }
            }

            $execution = $this->createExecution($data, $idempotencyKey);
            $record()->update(['execution_uuid' => $execution->uuid, 'status' => 'processing', 'completed_at' => null]);

            return $execution;
        });
    }

    public static function generateFingerprint(array $data): string
    {
        $canonical = [
            'connection_uuid' => $data['connection_uuid'] ?? '',
            'action_name' => $data['action_name'] ?? '',
            'action_version' => $data['action_version'] ?? '1.0',
            'payload' => self::normalizePayload($data['payload'] ?? null),
        ];

        $sortKeysRecursive = function (mixed $value) use (&$sortKeysRecursive) {
            if (is_array($value)) {
                if (array_keys($value) !== range(0, count($value) - 1)) {
                    ksort($value);
                }
                foreach ($value as $k => $v) {
                    $value[$k] = $sortKeysRecursive($v);
                }
            }
            return $value;
        };

        $canonical = $sortKeysRecursive($canonical);

        $json = json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return hash('sha256', (string) $json);
    }

    private static function normalizePayload(mixed $payload): mixed
    {
        if (is_array($payload)) {
            $filtered = [];
            foreach ($payload as $key => $value) {
                $filtered[$key] = self::normalizePayload($value);
            }
            return $filtered;
        }
        return $payload;
    }
}
