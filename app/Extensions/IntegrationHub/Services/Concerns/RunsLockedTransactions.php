<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services\Concerns;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Transactions that read before they write, run by concurrent processes.
 *
 * SQLite ignores row locks, and a deferred transaction that reads before it
 * writes fails at once with "database is locked" when another process wrote in
 * between. A first statement that writes nothing takes the write lock up front,
 * so concurrent processes wait for each other instead.
 */
trait RunsLockedTransactions
{
    /** Run the callback, retried on deadlocks and lock conflicts. */
    private function lockedTransaction(Closure $callback): mixed
    {
        return DB::transaction(function () use ($callback): mixed {
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::table('integration_outbox_messages')->whereRaw('0 = 1')->update(['status' => 'pending']);
            }

            return $callback();
        }, 5);
    }
}
