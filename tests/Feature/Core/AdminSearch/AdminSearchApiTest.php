<?php

declare(strict_types=1);

use App\Core\Extensions\Manager\ExtensionManager;
use App\Core\Settings\Models\PlatformSetting;
use App\Core\Websites\Contracts\WebsiteEngineInterface;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // Keep permission checks isolated from the seeded admin role.
    foreach (
        [
            'users.view',
            'roles.view',
            'settings.platform.view',
            'system.extensions.view',
            'website.pages.view',
            'website.menus.view',
        ] as $permission
    ) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
});

it('requires authentication for global administration search', function (): void {
    // Search has no public or guest-readable results.
    $this->getJson('/api/v1/admin/search?q=users')
        ->assertUnauthorized();
});

it('validates the query and enforces the maximum result limit', function (): void {
    // Invalid requests must fail before any provider performs work.
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->getJson('/api/v1/admin/search')
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.title', 'q')
        ->assertJsonPath('errors.0.source.pointer', '/data/attributes/q');

    $this->getJson('/api/v1/admin/search?q=x')
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.title', 'q');

    $this->getJson('/api/v1/admin/search?q=valid&limit=51')
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.title', 'limit');

    $this->getJson('/api/v1/admin/search?q=' . str_repeat('a', 101))
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.title', 'q');
});

it('returns no more results than the requested bounded limit', function (): void {
    // A provider may find many matches, but the public response stays bounded.
    $actor = User::factory()->create(['name' => 'Administrator']);
    $actor->givePermissionTo(['users.view', 'roles.view']);
    $this->actingAs($actor);

    foreach (range(1, 5) as $index) {
        User::factory()->create(['name' => 'Bounded Search User ' . $index]);
    }
    Role::create(['name' => 'Bounded Search Role', 'guard_name' => 'web']);

    $response = $this->getJson('/api/v1/admin/search?q=Bounded+Search&limit=2')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonCount(2, 'data');

    expect(collect($response->json('data'))->pluck('type')->all())
        ->toEqualCanonicalizing(['user', 'role']);
    expect(array_keys($response->json('data.0')))
        ->toBe(['type', 'id', 'label', 'destination', 'metadata']);
    expect($response->json('data.0.destination'))->toBe('/admin/users');
    expect($response->json('data.0'))->not->toHaveKey('email');
});

it('does not treat SQL LIKE metacharacters as broad search operators', function (): void {
    // Literal wildcard input must match literal text instead of scanning all names.
    $actor = User::factory()->create(['name' => 'Administrator']);
    $actor->givePermissionTo('users.view');
    $this->actingAs($actor);

    User::factory()->create(['name' => 'Ordinary Search Candidate']);
    User::factory()->create(['name' => 'Literal %_ Match']);

    $this->getJson('/api/v1/admin/search?q=%25_')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', 'Literal %_ Match');
});

it('filters results using each domain existing view permission', function (): void {
    // One authorized domain must not grant access to results from another domain.
    $actor = User::factory()->create(['name' => 'Authorized Search User']);
    $actor->givePermissionTo('users.view');
    $this->actingAs($actor);

    User::factory()->create(['name' => 'Permission Boundary User']);
    Role::create(['name' => 'Permission Boundary Role', 'guard_name' => 'web']);

    $response = $this->getJson('/api/v1/admin/search?q=Permission+Boundary')
        ->assertOk();

    expect(collect($response->json('data'))->pluck('type')->all())->toBe(['user']);
});

it('searches representative users roles and Website Engine resources', function (): void {
    // Core providers expose concise results while reusing each domain permission.
    $actor = User::factory()->create(['name' => 'Administrator']);
    $actor->givePermissionTo([
        'users.view',
        'roles.view',
        'website.pages.view',
        'website.menus.view',
    ]);
    $this->actingAs($actor);

    User::factory()->create(['name' => 'Spotlight User']);
    Role::create(['name' => 'Spotlight Editor', 'guard_name' => 'web']);

    $website = app(WebsiteEngineInterface::class);
    $website->createPage(['title' => 'Spotlight Page']);
    $website->createMenu(['name' => 'Spotlight Menu', 'code' => 'spotlight-menu']);

    $response = $this->getJson('/api/v1/admin/search?q=Spotlight')
        ->assertOk();

    expect(collect($response->json('data'))->pluck('type')->all())
        ->toEqualCanonicalizing(['user', 'role', 'website_page', 'website_menu']);
    expect(collect($response->json('data'))->pluck('destination')->all())
        ->toContain('/admin/users', '/admin/roles', '/admin/website/pages', '/admin/website/menus');
});

it('searches registered extensions using safe inventory metadata', function (): void {
    // Extension search uses the existing inventory and never exposes implementation paths.
    $actor = User::factory()->create(['name' => 'Administrator']);
    $actor->givePermissionTo('system.extensions.view');
    $this->actingAs($actor);

    $extensions = app(ExtensionManager::class)->all();
    expect($extensions)->not->toBeEmpty();
    $manifest = reset($extensions)->manifest();

    $response = $this->getJson('/api/v1/admin/search?q=' . urlencode($manifest->id))
        ->assertOk();
    $result = collect($response->json('data'))->firstWhere('type', 'extension');

    expect($result)->not->toBeNull()
        ->and($result['label'])->toBe($manifest->name)
        ->and($result['destination'])->toBe('/admin/extensions')
        ->and(array_keys($result['metadata']))->toBe(['version', 'enabled'])
        ->and($result)->not->toHaveKey('path');
});

it('searches setting descriptions without returning stored values or secrets', function (): void {
    // The settings provider searches a static allowlist, not the configuration JSON.
    $actor = User::factory()->create(['name' => 'Administrator']);
    $actor->givePermissionTo('settings.platform.view');
    $this->actingAs($actor);

    PlatformSetting::current()->update([
        'settings' => [
            'site_name' => 'Private configuration sentinel',
            'locale' => 'fr',
            'api_secret' => 'secret-value-sentinel',
        ],
    ]);

    $this->getJson('/api/v1/admin/search?q=Private+configuration')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $response = $this->getJson('/api/v1/admin/search?q=Site+name')
        ->assertOk()
        ->assertJsonPath('data.0.type', 'setting')
        ->assertJsonPath('data.0.label', 'Site name')
        ->assertJsonPath('data.0.destination', '/admin/settings');

    expect($response->getContent())->not->toContain('Private configuration sentinel');
    expect($response->getContent())->not->toContain('secret-value-sentinel');

    // The platform locale uses its real setting key while "language" remains searchable.
    $localeResponse = $this->getJson('/api/v1/admin/search?q=language')
        ->assertOk()
        ->assertJsonPath('data.0.id', 'setting:locale')
        ->assertJsonPath('data.0.label', 'Default locale');

    expect($localeResponse->getContent())->not->toContain('"fr"');
});
