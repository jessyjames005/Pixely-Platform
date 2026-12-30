<?php

/**
 * Functional tests for the public Pixely Music registration.
 *
 * Registering must create a real platform account (the only thing the login
 * endpoint knows) plus the Music listener profile attached to it.
 */

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\Music\Models\MusicUser;
use App\Extensions\Music\Providers\MusicServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->register(MusicServiceProvider::class);

    if (! Schema::hasTable('music_users')) {
        app(ExtensionMigrationRunner::class)->migrate('music');
    }
});

const MUSIC_REGISTER_URL = '/api/v1/public/music/auth/register';

/**
 * Attributes flagged by a JSON:API validation error response.
 *
 * @return list<string>
 */
function music_invalid_attributes(\Illuminate\Testing\TestResponse $response): array
{
    return collect($response->json('errors') ?? [])
        ->map(static fn (array $error): string => basename((string) ($error['source']['pointer'] ?? '')))
        ->values()
        ->all();
}

it('creates a platform account and its Music listener profile', function (): void {
    /** @var TestCase $this */
    $this->postJson(MUSIC_REGISTER_URL, [
        'name' => 'pixely_test',
        'email' => 'pixely.test@example.fr',
        'password' => 'password-123',
    ])
        ->assertCreated()
        ->assertJsonPath('data.email', 'pixely.test@example.fr')
        ->assertJsonPath('data.role', 'listener')
        ->assertJsonMissingPath('data.password');

    $user = User::query()->where('email', 'pixely.test@example.fr')->firstOrFail();
    $profile = MusicUser::query()->where('email', 'pixely.test@example.fr')->firstOrFail();

    expect($profile->user_id)->toBe($user->id)
        ->and(Hash::check('password-123', $user->password))->toBeTrue()
        ->and($profile->getRawOriginal('password'))->toBeNull()
        ->and($user->getRoleNames())->toHaveCount(0);
});

it('lets the new listener sign in with the platform login', function (): void {
    /** @var TestCase $this */
    $this->postJson(MUSIC_REGISTER_URL, [
        'name' => 'pixely_test',
        'email' => 'pixely.test@example.fr',
        'password' => 'password-123',
    ])->assertCreated();

    $this->json('POST', '/api/v1/auth/login', [
        'email' => 'pixely.test@example.fr',
        'password' => 'password-123',
    ], ['Accept' => 'application/vnd.api+json', 'Content-Type' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.attributes.email', 'pixely.test@example.fr');
});

it('rejects an email already used by a platform account', function (): void {
    /** @var TestCase $this */
    User::factory()->create(['email' => 'taken@example.fr']);

    $response = $this->postJson(MUSIC_REGISTER_URL, [
        'name' => 'Someone',
        'email' => 'taken@example.fr',
        'password' => 'password-123',
    ])->assertUnprocessable();

    expect(music_invalid_attributes($response))->toBe(['email']);

    expect(MusicUser::query()->count())->toBe(0);
});

it('rejects an email already registered as a listener', function (): void {
    /** @var TestCase $this */
    $payload = ['name' => 'First', 'email' => 'dup@example.fr', 'password' => 'password-123'];

    $this->postJson(MUSIC_REGISTER_URL, $payload)->assertCreated();
    $response = $this->postJson(MUSIC_REGISTER_URL, $payload)->assertUnprocessable();

    expect(music_invalid_attributes($response))->toBe(['email']);

    expect(User::query()->where('email', 'dup@example.fr')->count())->toBe(1);
});

it('validates name, email and password', function (): void {
    /** @var TestCase $this */
    $response = $this->postJson(MUSIC_REGISTER_URL, [
        'name' => '',
        'email' => 'not-an-email',
        'password' => 'short',
    ])->assertUnprocessable();

    expect(music_invalid_attributes($response))->toBe(['name', 'email', 'password'])
        ->and(User::query()->count())->toBe(0)
        ->and(MusicUser::query()->count())->toBe(0);
});
