<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Console\Commands;

use App\Extensions\IntegrationHub\Vault\CredentialAudit;
use App\Extensions\IntegrationHub\Vault\CredentialVault;
use App\Extensions\IntegrationHub\Vault\VaultFactory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Operates the credential vault: check, migrate legacy values, rotate the key. */
final class VaultCommand extends Command
{
    protected $signature = 'integration-hub:vault {action : check, migrate or rewrap}';

    protected $description = 'Check the credential vault, migrate legacy secrets or re-wrap data keys';

    public function handle(): int
    {
        $action = (string) $this->argument('action');

        if (! in_array($action, ['check', 'migrate', 'rewrap'], true)) {
            $this->error('Unknown action. Use check, migrate or rewrap.');

            return self::INVALID;
        }

        try {
            $vault = VaultFactory::make();
            $probe = $vault->open($vault->seal(['probe' => true], 'check'), 'check');
        } catch (Throwable $e) {
            $this->error('The vault is not usable: ' . $this->safeMessage($e));

            return self::FAILURE;
        }

        if ($action === 'check') {
            $this->info($probe === ['probe' => true] ? 'The vault is working.' : 'Unexpected vault result.');

            return self::SUCCESS;
        }

        $done = 0;
        $failed = 0;

        foreach (DB::table('integration_connections')->whereNotNull('credentials')->get() as $row) {
            $isEnvelope = CredentialVault::isEnvelope($row->credentials);

            if ($isEnvelope !== ($action === 'rewrap')) {
                continue;
            }

            try {
                $value = $action === 'rewrap'
                    ? $vault->rewrap($row->credentials)
                    : $vault->seal(json_decode(decrypt($row->credentials, false), true), $row->uuid);

                // Skipped if the secret changed meanwhile.
                $updated = DB::table('integration_connections')
                    ->where('id', $row->id)
                    ->where('credentials', $row->credentials)
                    ->update(['credentials' => $value]);

                if ($updated === 1) {
                    CredentialAudit::record($row->uuid, $action === 'rewrap' ? 'rewrapped' : 'migrated');
                    $done++;
                }
            } catch (Throwable $e) {
                $failed++;
                $this->error("Connection [{$row->uuid}]: " . $this->safeMessage($e));
            }
        }

        $this->info("Processed [{$done}] connections, [{$failed}] failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** Vault messages are written to be safe; anything else may carry secrets. */
    private function safeMessage(Throwable $e): string
    {
        return $e instanceof \App\Extensions\IntegrationHub\Vault\VaultException ? $e->getMessage() : $e::class;
    }
}
