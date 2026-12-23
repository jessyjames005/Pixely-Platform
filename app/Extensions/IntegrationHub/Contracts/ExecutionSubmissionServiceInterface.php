<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Contracts;

use App\Extensions\IntegrationHub\Models\IntegrationExecution;

interface ExecutionSubmissionServiceInterface
{
    /**
     * Submit a new integration execution and create its transactional outbox message.
     *
     * @param array{
     *     connection_uuid: string,
     *     action_name: string,
     *     action_version?: string,
     *     payload?: array|null,
     *     idempotency_key?: string|null,
     *     deadline_at?: \Carbon\Carbon|string|null
     * } $data
     */
    public function submit(array $data): IntegrationExecution;
}
