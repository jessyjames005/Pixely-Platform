<?php

/**
 * Migration for the personal playlists of Pixely Music listeners.
 *
 * Items are self-contained (YouTube video id + display data) so a playlist
 * works for any video the listener plays, not only for catalogue tracks.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMusicUserPlaylistsTables extends Migration
{
    public function up(): void
    {
        Schema::create('music_user_playlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();

            $table->index('user_id');
        });

        Schema::create('music_user_playlist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('playlist_id')->constrained('music_user_playlists')->cascadeOnDelete();
            $table->string('youtube_video_id', 32);
            $table->string('title', 255);
            $table->string('artist', 255)->nullable();
            $table->string('artwork_url', 2048)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['playlist_id', 'youtube_video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('music_user_playlist_items');
        Schema::dropIfExists('music_user_playlists');
    }
}
