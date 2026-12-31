<?php

declare(strict_types=1);

use App\Extensions\Music\Providers\MusicServiceProvider;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(fn () => app()->register(MusicServiceProvider::class));

it('links a phone to the screen', function (): void {
    $room = $this->postJson('/api/v1/public/music/mic-rooms')->assertCreated()->json('data');
    $base = "/api/v1/public/music/mic-rooms/{$room['code']}";
    $seat = $this->postJson("{$base}/join", ['name' => 'Jess'])->assertCreated()->json('data');

    $this->postJson("{$base}/voice", $seat + ['voiced' => 3, 'steady' => 1])->assertOk();
    $this->postJson("{$base}/sync", ['token' => $room['token'], 'status' => 'singing'])
        ->assertJsonPath('data.players.0.voiced', 3);
    $this->postJson("{$base}/sync", ['token' => 'wrong', 'status' => 'over'])->assertForbidden();
});
