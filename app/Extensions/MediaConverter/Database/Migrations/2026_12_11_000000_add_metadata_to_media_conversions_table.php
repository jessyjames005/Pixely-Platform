<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds display metadata (title, artist, thumbnail) and the download file name.
 */
class AddMetadataToMediaConversionsTable extends Migration
{
    /**
     * Store what the public UI shows and how the converted file is named.
     */
    public function up(): void
    {
        Schema::table('media_conversions', function (Blueprint $table): void {
            $table->string('title', 300)->nullable()->after('quality');
            $table->string('artist', 200)->nullable()->after('title');
            $table->string('thumbnail_url', 2048)->nullable()->after('artist');
            $table->string('download_name', 200)->nullable()->after('thumbnail_url');
        });
    }

    /**
     * Remove the metadata columns on rollback.
     */
    public function down(): void
    {
        Schema::table('media_conversions', function (Blueprint $table): void {
            $table->dropColumn(['title', 'artist', 'thumbnail_url', 'download_name']);
        });
    }
}
