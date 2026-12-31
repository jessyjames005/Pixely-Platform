<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Append-only trail of credential changes. It never stores secret values. */
final class CredentialAudit
{
    public static function record(string $connectionUuid, string $action): void
    {
        DB::table('integration_credential_audits')->insert([
            'connection_uuid' => $connectionUuid,
            'action' => $action,
            'user_id' => Auth::id(),
            'created_at' => now(),
        ]);
    }
}
