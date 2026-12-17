<?php

/**
 * Migration for the Music track metadata cache.
 *
 * One row per YouTube video: clean title and artist, duration and release year.
 * It feeds favorites, playlists and (later) the charts and the blind test, so
 * every feature shows the same data and the YouTube API is asked only once.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMusicTrackMetaTable extends Migration
{
    public function up(): void
    {
        Schema::create('music_track_meta', function (Blueprint $table): void {
            $table->id();
            $table->string('youtube_video_id', 32)->unique();
            $table->string('title', 255);
            $table->string('artist', 255)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            // "release": date of an auto-generated "Topic" upload (the release date);
            // "upload": date of the video upload, only an approximation of the release.
            $table->string('year_source', 16)->nullable();
            $table->string('artwork_url', 2048)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('release_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('music_track_meta');
    }
}
