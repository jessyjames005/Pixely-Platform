<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIntegrationExecutionAttemptsTable extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('integration_execution_attempts')) {
            return;
        }

        Schema::create('integration_execution_attempts', function (Blueprint $table) {
            $table->uuid('execution_uuid');
            $table->unsignedInteger('id');
            $table->string('status')->default('pending');
            $table->string('lease_token')->nullable();
            $table->timestamp('lease_expires_at')->nullable();
            $table->json('result')->nullable();
            $table->json('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->primary(['execution_uuid', 'id']);

            $table->foreign('execution_uuid', 'integration_attempt_exec_fk')
                  ->references('uuid')
                  ->on('integration_executions')
                  ->onDelete('cascade');

            $table->index('status');
            $table->index('lease_expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_execution_attempts');
    }
}
