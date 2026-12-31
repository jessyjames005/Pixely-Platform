<?php

/**
 * Migration linking a conversion to the account that requested it, so a
 * signed-in user can list their own recent conversions.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUserIdToMediaConversionsTable extends Migration
{
    public function up(): void
    {
        Schema::table('media_conversions', function (Blueprint $table): void {
            // Older conversions (created before converting required an account) keep no owner.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('media_conversions', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
}
