<?php

/**
 * Functional tests for the personal playlists of Pixely Music listeners.
 *
 * The API is reserved to the signed-in owner: other users' playlists must be
 * indistinguishable from missing ones.
 */

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\Music\Models\UserPlaylist;
use App\Extensions\Music\Providers\MusicServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

const PLAYLISTS_URL = '/api/v1/me/music/playlists';

beforeEach(function (): void {
    app()->register(MusicServiceProvider::class);

    if (! Schema::hasTable('music_user_playlists')) {
        app(ExtensionMigrationRunner::class)->migrate('music');
    }
});

function music_video(array $overrides = []): array
{
    return $overrides + [
        'youtube_video_id' => 'dQw4w9WgXcQ',
        'title' => 'Never Gonna Give You Up',
        'artist' => 'Rick Astley',
        'artwork_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
        'duration_ms' => 213000,
    ];
}

it('requires authentication for every playlist endpoint', function (): void {
    /** @var TestCase $this */
    $this->getJson(PLAYLISTS_URL)->assertUnauthorized();
    $this->postJson(PLAYLISTS_URL, ['name' => 'Mix'])->assertUnauthorized();
    $this->getJson(PLAYLISTS_URL . '/1')->assertUnauthorized();
    $this->patchJson(PLAYLISTS_URL . '/1', ['name' => 'Mix'])->assertUnauthorized();
    $this->deleteJson(PLAYLISTS_URL . '/1')->assertUnauthorized();
    $this->postJson(PLAYLISTS_URL . '/1/items', music_video())->assertUnauthorized();
    $this->deleteJson(PLAYLISTS_URL . '/1/items/1')->assertUnauthorized();
});

it('creates, lists, renames and deletes the own playlists', function (): void {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create());

    $created = $this->postJson(PLAYLISTS_URL, ['name' => '  Road trip  '])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Road trip')
        ->assertJsonPath('data.items_count', 0);
    $id = $created->json('data.id');

    $this->getJson(PLAYLISTS_URL)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.cover_url', null);

    $this->patchJson(PLAYLISTS_URL . '/' . $id, ['name' => 'Summer'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Summer');

    $this->deleteJson(PLAYLISTS_URL . '/' . $id)->assertNoContent();
    $this->getJson(PLAYLISTS_URL)->assertOk()->assertJsonCount(0, 'data');
});

it('validates the playlist name', function (): void {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create());

    $this->postJson(PLAYLISTS_URL, ['name' => ''])->assertUnprocessable();
    $this->postJson(PLAYLISTS_URL, ['name' => str_repeat('a', 101)])->assertUnprocessable();
});

it('limits the number of playlists per user', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $this->actingAs($user);

    for ($i = 0; $i < UserPlaylist::MAX_PER_USER; $i++) {
        UserPlaylist::create(['user_id' => $user->id, 'name' => "List {$i}"]);
    }

    $this->postJson(PLAYLISTS_URL, ['name' => 'One too many'])->assertUnprocessable();
});

it('adds videos, ignores duplicates and removes them', function (): void {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create());
    $id = $this->postJson(PLAYLISTS_URL, ['name' => 'Mix'])->json('data.id');

    $first = $this->postJson(PLAYLISTS_URL . "/{$id}/items", music_video())
        ->assertCreated()
        ->assertJsonPath('meta.already_in_playlist', false);
    $this->postJson(PLAYLISTS_URL . "/{$id}/items", music_video(['youtube_video_id' => 'abcdefghijk', 'title' => 'Second']))
        ->assertCreated()
        ->assertJsonPath('data.position', 2);

    // Same video again: no duplicate, same item returned.
    $this->postJson(PLAYLISTS_URL . "/{$id}/items", music_video())
        ->assertOk()
        ->assertJsonPath('meta.already_in_playlist', true)
        ->assertJsonPath('data.id', $first->json('data.id'));

    $this->getJson(PLAYLISTS_URL)->assertJsonPath('data.0.cover_url', 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg');

    $this->getJson(PLAYLISTS_URL . "/{$id}")
        ->assertOk()
        ->assertJsonPath('data.items_count', 2)
        ->assertJsonPath('data.items.0.title', 'Never Gonna Give You Up')
        ->assertJsonPath('data.items.1.title', 'Second');

    $this->deleteJson(PLAYLISTS_URL . "/{$id}/items/" . $first->json('data.id'))->assertNoContent();
    $this->deleteJson(PLAYLISTS_URL . "/{$id}/items/" . $first->json('data.id'))->assertNotFound();
    $this->getJson(PLAYLISTS_URL . "/{$id}")->assertJsonPath('data.items_count', 1);
});

it('validates the video payload', function (): void {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create());
    $id = $this->postJson(PLAYLISTS_URL, ['name' => 'Mix'])->json('data.id');

    $this->postJson(PLAYLISTS_URL . "/{$id}/items", music_video(['youtube_video_id' => 'bad id!']))->assertUnprocessable();
    $this->postJson(PLAYLISTS_URL . "/{$id}/items", music_video(['title' => '']))->assertUnprocessable();
    $this->postJson(PLAYLISTS_URL . "/{$id}/items", music_video(['artwork_url' => 'javascript:alert(1)']))->assertUnprocessable();
});

it('hides the playlists of other users', function (): void {
    /** @var TestCase $this */
    $owner = User::factory()->create();
    $playlist = UserPlaylist::create(['user_id' => $owner->id, 'name' => 'Private']);
    $item = $playlist->items()->create(music_video() + ['position' => 1]);

    $this->actingAs(User::factory()->create());

    $this->getJson(PLAYLISTS_URL)->assertOk()->assertJsonCount(0, 'data');
    $this->getJson(PLAYLISTS_URL . "/{$playlist->id}")->assertNotFound();
    $this->patchJson(PLAYLISTS_URL . "/{$playlist->id}", ['name' => 'Hijacked'])->assertNotFound();
    $this->postJson(PLAYLISTS_URL . "/{$playlist->id}/items", music_video(['youtube_video_id' => 'zzzzzzzzzzz']))->assertNotFound();
    $this->deleteJson(PLAYLISTS_URL . "/{$playlist->id}/items/{$item->id}")->assertNotFound();
    $this->deleteJson(PLAYLISTS_URL . "/{$playlist->id}")->assertNotFound();

    expect($playlist->fresh()->name)->toBe('Private')
        ->and($playlist->items()->count())->toBe(1);
});
