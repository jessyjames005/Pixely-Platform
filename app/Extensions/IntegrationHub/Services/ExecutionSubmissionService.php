<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Contracts\ExecutionSubmissionServiceInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationExecutionRepositoryInterface;
use App\Extensions\IntegrationHub\Contracts\IntegrationOutboxMessageRepositoryInterface;
use App\Extensions\IntegrationHub\Enums\ExecutionStatus;
use App\Extensions\IntegrationHub\Exceptions\IdempotencyConflictException;
use App\Extensions\IntegrationHub\Exceptions\IdempotencyRaceException;
use App\Extensions\IntegrationHub\Models\IntegrationExecution;
use Illuminate\Database\QueryException;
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
        return DB::transaction(function () use ($data) {
            $executionUuid = (string) Str::uuid();
            $outboxUuid = (string) Str::uuid();
            $actionVersion = $data['action_version'] ?? '1.0';

            $execution = $this->executionRepository->create([
                'uuid' => $executionUuid,
                'connection_uuid' => $data['connection_uuid'],
                'action_name' => $data['action_name'],
                'action_version' => $actionVersion,
                'status' => ExecutionStatus::Pending->value,
                'payload' => $data['payload'] ?? null,
                'idempotency_key' => null,
                'deadline_at' => $data['deadline_at'] ?? null,
            ]);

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

    private function submitWithIdempotency(array $data, string $idempotencyKey): IntegrationExecution
    {
        $payloadHash = self::generateFingerprint($data);

        try {
            return DB::transaction(function () use ($data, $idempotencyKey, $payloadHash) {
                $existing = DB::table('integration_idempotency_keys')
                    ->where('connection_uuid', $data['connection_uuid'])
                    ->where('key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    if ($existing->payload_hash !== $payloadHash) {
                        throw new IdempotencyConflictException($data['connection_uuid'], $idempotencyKey);
                    }

                    if ($existing->execution_uuid !== null) {
                        $execution = $this->executionRepository->findByUuid($existing->execution_uuid);
                        if ($execution !== null) {
                            return $execution;
                        }
                    }
                }

                $executionUuid = (string) Str::uuid();
                $outboxUuid = (string) Str::uuid();
                $actionVersion = $data['action_version'] ?? '1.0';

                $execution = $this->executionRepository->create([
                    'uuid' => $executionUuid,
                    'connection_uuid' => $data['connection_uuid'],
                    'action_name' => $data['action_name'],
                    'action_version' => $actionVersion,
                    'status' => ExecutionStatus::Pending->value,
                    'payload' => $data['payload'] ?? null,
                    'idempotency_key' => $idempotencyKey,
                    'deadline_at' => $data['deadline_at'] ?? null,
                ]);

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

                try {
                    DB::table('integration_idempotency_keys')->insert([
                        'connection_uuid' => $data['connection_uuid'],
                        'key' => $idempotencyKey,
                        'execution_uuid' => $executionUuid,
                        'payload_hash' => $payloadHash,
                        'status' => 'processing',
                        'expires_at' => now()->addDay(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (QueryException $e) {
                    $existing = DB::table('integration_idempotency_keys')
                        ->where('connection_uuid', $data['connection_uuid'])
                        ->where('key', $idempotencyKey)
                        ->first();

                    if ($existing !== null) {
                        if ($existing->payload_hash !== $payloadHash) {
                            throw new IdempotencyConflictException($data['connection_uuid'], $idempotencyKey);
                        }

                        if ($existing->execution_uuid !== null) {
                            $winningExecution = $this->executionRepository->findByUuid($existing->execution_uuid);
                            if ($winningExecution !== null) {
                                throw new IdempotencyRaceException($winningExecution);
                            }
                        }
                    }

                    throw $e;
                }

                return $execution;
            });
        } catch (IdempotencyRaceException $e) {
            return $e->execution;
        }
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
                $lowerKey = strtolower((string) $key);
                if (in_array($lowerKey, ['password', 'secret', 'token', 'authorization', 'api_key', 'apikey'], true)) {
                    continue;
                }
                $filtered[$key] = self::normalizePayload($value);
            }
            return $filtered;
        }
        return $payload;
    }
}
