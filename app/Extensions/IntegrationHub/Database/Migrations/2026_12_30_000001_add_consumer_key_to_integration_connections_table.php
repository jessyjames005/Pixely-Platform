<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConsumerKeyToIntegrationConnectionsTable extends Migration
{
    public function up(): void
    {
        // Also run by the Laravel migrator: stay idempotent.
        if (Schema::hasColumn('integration_connections', 'consumer_key')) {
            return;
        }

        Schema::table('integration_connections', function (Blueprint $table) {
            $table->string('consumer_key', 64)->nullable()->unique('integration_conn_consumer_uq');
            $table->boolean('allow_private_network')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('integration_connections', function (Blueprint $table) {
            $table->dropUnique('integration_conn_consumer_uq');
            $table->dropColumn(['consumer_key', 'allow_private_network']);
        });
    }
}
