<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create the media_conversions table.
 */
class CreateMediaConversionsTable extends Migration
{
    /**
     * Store private conversion state and temporary source/output references.
     */
    public function up(): void
    {
        Schema::create('media_conversions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('status', 20)->default('queued')->index();
            $table->text('source_url')->nullable();
            $table->string('source_disk', 40)->nullable();
            $table->string('source_path')->nullable();
            $table->string('source_mime', 120)->nullable();
            $table->string('format', 8);
            $table->string('quality', 20);
            $table->string('output_disk', 40)->nullable();
            $table->string('output_path')->nullable();
            $table->string('error_code', 80)->nullable();
            $table->timestamp('rights_confirmed_at');
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    /**
     * Remove the conversion ledger when the extension migration is rolled back.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_conversions');
    }
}
