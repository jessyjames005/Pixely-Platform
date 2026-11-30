<?php

/**
 * Migration for CinemaMovie extension users and members table.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCinemaUsersTable extends Migration
{
    public function up(): void
    {
        Schema::create('cinema_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('role', 30)->default('viewer');
            $table->string('status', 20)->default('active');
            $table->string('oauth_provider')->nullable();
            $table->string('oauth_id')->nullable();
            $table->boolean('two_factor_enabled')->default(false);
            $table->string('two_factor_secret')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cinema_users');
    }
}
