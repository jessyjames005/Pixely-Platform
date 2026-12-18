<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIntegrationExecutionsTable extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('integration_executions')) {
            return;
        }

        Schema::create('integration_executions', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('connection_uuid');
            $table->string('action_name');
            $table->string('action_version')->default('1.0');
            $table->string('status')->default('pending');
            $table->json('payload')->nullable();
            $table->json('result')->nullable();
            $table->json('error')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->json('idempotency_config')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->foreign('connection_uuid', 'integration_exec_conn_fk')
                  ->references('uuid')
                  ->on('integration_connections')
                  ->onDelete('cascade');

            $table->index('status');
            $table->index('connection_uuid');
            $table->index('idempotency_key');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_executions');
    }
}
