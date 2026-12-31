<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIntegrationExecutionCurrentAttemptsTable extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('integration_execution_current_attempts')) {
            return;
        }

        Schema::create('integration_execution_current_attempts', function (Blueprint $table) {
            $table->uuid('execution_uuid')->primary();
            $table->unsignedInteger('attempt_id');
            $table->timestamps();

            $table->foreign('execution_uuid', 'integration_curr_exec_fk')
                  ->references('uuid')
                  ->on('integration_executions')
                  ->onDelete('cascade');

            $table->foreign(['execution_uuid', 'attempt_id'], 'integration_curr_attempt_fk')
                  ->references(['execution_uuid', 'id'])
                  ->on('integration_execution_attempts')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_execution_current_attempts');
    }
}
