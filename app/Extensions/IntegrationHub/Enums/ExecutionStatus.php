<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Enums;

enum ExecutionStatus: string
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Retrying = 'retrying';
    case Failed = 'failed';
    case TimedOut = 'timed_out';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Succeeded,
            self::Failed,
            self::TimedOut,
            self::Cancelled,
        ], true);
    }
}
