<?php

/**
 * Migration for Lyrics extension table.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLyricsTables extends Migration
{
    public function up(): void
    {
        Schema::create('lyrics_items', function (Blueprint $table): void {
            $table->id();
            $table->string('artist');
            $table->string('title');
            $table->string('source')->default('lrclib');
            $table->boolean('has_timestamps')->default(false);
            $table->string('sync_level')->default('line'); // plain, line, word, syllable
            $table->longText('lyrics');
            $table->json('timed_lyrics')->nullable();
            $table->string('language')->default('en');
            $table->timestamps();

            $table->unique(['artist', 'title', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lyrics_items');
    }
}
