<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIntegrationCredentialVaultTables extends Migration
{
    public function up(): void
    {
        // Also run by the Laravel migrator: stay idempotent.
        if (Schema::hasTable('integration_credential_audits')) {
            return;
        }

        Schema::table('integration_connections', function (Blueprint $table) {
            $table->timestamp('credentials_rotated_at')->nullable();
            $table->timestamp('credentials_revoked_at')->nullable();
        });

        // No foreign key: the trail outlives the connection.
        Schema::create('integration_credential_audits', function (Blueprint $table) {
            $table->id();
            $table->uuid('connection_uuid')->index('integration_cred_audit_conn_idx');
            $table->string('action', 20);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_credential_audits');
        Schema::table('integration_connections', function (Blueprint $table) {
            $table->dropColumn(['credentials_rotated_at', 'credentials_revoked_at']);
        });
    }
}
