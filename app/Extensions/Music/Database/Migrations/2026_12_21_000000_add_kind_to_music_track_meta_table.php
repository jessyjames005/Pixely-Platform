<?php

/**
 * Migration adding the kind of video ("song" or "video") to the track metadata
 * cache, so search results can be split like YouTube Music does.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddKindToMusicTrackMetaTable extends Migration
{
    public function up(): void
    {
        Schema::table('music_track_meta', function (Blueprint $table): void {
            // Rows resolved before this migration keep a null kind and are classified on read.
            $table->string('kind', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('music_track_meta', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });
    }
}
