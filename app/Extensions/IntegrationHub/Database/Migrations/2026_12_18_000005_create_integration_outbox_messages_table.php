<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIntegrationOutboxMessagesTable extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('integration_outbox_messages')) {
            return;
        }

        Schema::create('integration_outbox_messages', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('execution_uuid')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('available_at');
            $table->string('relay_token')->nullable();
            $table->timestamp('relay_expires_at')->nullable();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->json('payload')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->foreign('execution_uuid', 'integration_outbox_exec_fk')
                  ->references('uuid')
                  ->on('integration_executions')
                  ->onDelete('set null');

            $table->index('status');
            $table->index('available_at');
            $table->index('relay_expires_at');
            $table->index('execution_uuid');
            $table->index(['status', 'available_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_outbox_messages');
    }
}
