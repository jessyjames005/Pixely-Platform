<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Groups conversions created together so they can be listed and zipped as one batch.
 */
class AddBatchIdToMediaConversionsTable extends Migration
{
    /**
     * Add the client-generated batch identifier.
     */
    public function up(): void
    {
        Schema::table('media_conversions', function (Blueprint $table): void {
            $table->uuid('batch_id')->nullable()->index()->after('uuid');
        });
    }

    /**
     * Drop the batch identifier on rollback.
     */
    public function down(): void
    {
        Schema::table('media_conversions', function (Blueprint $table): void {
            $table->dropIndex(['batch_id']);
            $table->dropColumn('batch_id');
        });
    }
}
