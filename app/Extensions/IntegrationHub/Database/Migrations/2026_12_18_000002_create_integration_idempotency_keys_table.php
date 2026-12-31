<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIntegrationIdempotencyKeysTable extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('integration_idempotency_keys')) {
            return;
        }

        Schema::create('integration_idempotency_keys', function (Blueprint $table) {
            $table->uuid('connection_uuid');
            $table->string('key');
            $table->uuid('execution_uuid')->nullable();
            $table->string('payload_hash');
            $table->string('status')->default('processing');
            $table->json('response_snapshot')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->primary(['connection_uuid', 'key'], 'integration_idemp_pk');

            $table->foreign('connection_uuid', 'integration_idemp_conn_fk')
                  ->references('uuid')
                  ->on('integration_connections')
                  ->onDelete('cascade');

            $table->foreign('execution_uuid', 'integration_idemp_exec_fk')
                  ->references('uuid')
                  ->on('integration_executions')
                  ->onDelete('set null');

            $table->index('expires_at');
            $table->index('payload_hash');
            $table->index('execution_uuid');
            $table->index('connection_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_idempotency_keys');
    }
}
