<?php

declare(strict_types=1);

use App\Core\Extensions\Contracts\ExtensionStateRepositoryInterface;
use App\Core\Extensions\Configuration\ExtensionConfigurationRepositoryInterface;
use App\Core\Extensions\Repositories\InMemoryExtensionStateRepository;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withHeaders([
        'Accept' => 'application/vnd.api+json',
    ]);

    Permission::firstOrCreate(['name' => 'system.extensions.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'system.extensions.manage', 'guard_name' => 'web']);

    // Extension state is normally persisted to a real JSON file on disk.
    // Swap it for an in-memory repository during tests so enabling or
    // disabling an extension never leaks between test runs.
    $this->app->singleton(
        ExtensionStateRepositoryInterface::class,
        InMemoryExtensionStateRepository::class,
    );

    // The extension is already registered in the (unaffected) registry
    // from the initial Kernel boot. Only seed its *state* directly in
    // the fresh in-memory repository, without re-registering it.
    $manager = $this->app->make(\App\Core\Extensions\Manager\ExtensionManager::class);
    $galleryExtension = $manager->all()['gallery'];

    $this->app->make(ExtensionStateRepositoryInterface::class)->save(
        new \App\Core\Extensions\State\ExtensionState(
            extension: $galleryExtension,
            status: \App\Core\Extensions\Enum\ExtensionStatus::Enabled,
        ),
    );
});

it('requires authentication to list extensions', function () {
    $response = $this->withHeaders([
        'Accept' => 'application/vnd.api+json',
    ])->get('/api/v1/extensions');

    $response->assertStatus(401);
});

it('requires system.extensions.view to list extensions', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->withHeaders([
        'Accept' => 'application/vnd.api+json',
    ])->get('/api/v1/extensions');

    $response->assertStatus(403);
});

it('lists registered extensions with their state', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $this->actingAs($user);

    $response = $this->withHeaders([
        'Accept' => 'application/vnd.api+json',
    ])->get('/api/v1/extensions');

    $response
        ->assertOk()
        ->assertJsonFragment(['id' => 'gallery']);
});

it('displays a single extension detail', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $this->actingAs($user);

    $response = $this->getJson('/api/v1/extensions/gallery', [
        'Accept' => 'application/vnd.api+json',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('data.id', 'gallery')
        ->assertJsonStructure(['data' => ['id', 'name', 'version', 'dependencies', 'enabled', 'path', 'providers', 'capabilities']])
        ->assertJsonFragment(['capabilities' => ['navigation', 'routes', 'permissions']]);
});

it('returns 404 for an unknown extension', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $this->actingAs($user);

    $response = $this->getJson('/api/v1/extensions/does-not-exist', [
        'Accept' => 'application/vnd.api+json',
    ]);

    $response->assertNotFound();
});

it('requires system.extensions.manage (not just view) to enable/disable', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $this->actingAs($user);

    $response = $this->postJson('/api/v1/extensions/gallery/disable', [], [
        'Accept' => 'application/vnd.api+json',
    ]);

    $response->assertStatus(403);
});

it('disables and re-enables an extension', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.manage');
    $this->actingAs($user);

    $this->postJson('/api/v1/extensions/gallery/disable', [], [
        'Accept' => 'application/vnd.api+json',
    ])
        ->assertOk()
        ->assertJsonPath('data.enabled', false);

    $this->postJson('/api/v1/extensions/gallery/enable', [], [
        'Accept' => 'application/vnd.api+json',
    ])
        ->assertOk()
        ->assertJsonPath('data.enabled', true);
});

it('records an audit log entry when enabling/disabling', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.manage');
    $this->actingAs($user);

    $this->postJson('/api/v1/extensions/gallery/disable', [], [
        'Accept' => 'application/vnd.api+json',
    ])->assertOk();

    $this->assertDatabaseHas('extension_audit_logs', [
        'extension_id' => 'gallery',
        'action' => 'disable',
        'user_id' => $user->id,
    ]);
});

it('reads and updates an extension configuration', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $user->givePermissionTo('system.extensions.manage');
    $this->actingAs($user);

    $this->putJson('/api/v1/extensions/gallery/config', ['max_upload_size' => 5], [
        'Accept' => 'application/vnd.api+json',
    ])
        ->assertOk()
        ->assertJsonPath('data.values.max_upload_size', 5);

    $this->getJson('/api/v1/extensions/gallery/config', [
        'Accept' => 'application/vnd.api+json',
    ])
        ->assertOk()
        ->assertJsonPath('data.values.max_upload_size', 5)
        ->assertJsonStructure(['data' => ['defaults', 'values']]);
});

it('exposes the typed settings schema through the extension capability model', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $this->actingAs($user);

    $response = $this->getJson('/api/v1/extensions/files', [
        'Accept' => 'application/vnd.api+json',
    ])->assertOk();

    $response->assertJsonFragment(['capabilities' => ['settings', 'navigation', 'routes', 'permissions']]);
});

it('returns declared defaults for a never-configured extension, not an empty payload', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $this->actingAs($user);

    $response = $this->getJson('/api/v1/extensions/files/config', [
        'Accept' => 'application/vnd.api+json',
    ])->assertOk();

    $response->assertJsonPath('data.defaults.max_file_size_kb', 5120);
    $response->assertJsonPath('data.values.max_file_size_kb', 5120);
});

it('returns the typed settings schema for an extension', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $this->actingAs($user);

    $this->getJson('/api/v1/extensions/files/settings-schema', [
        'Accept' => 'application/vnd.api+json',
    ])
        ->assertOk()
        ->assertJsonPath('data.extension_id', 'files')
        ->assertJsonPath('data.schema.max_file_size_kb.type', 'integer')
        ->assertJsonPath('data.schema.allowed_mimes.type', 'string[]');
});

it('returns 404 when requesting a settings schema for an unknown extension', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.view');
    $this->actingAs($user);

    $this->getJson('/api/v1/extensions/not-installed/settings-schema', [
        'Accept' => 'application/vnd.api+json',
    ])->assertNotFound();
});

it('validates typed extension settings before saving configuration', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.manage');
    $this->actingAs($user);

    $this->putJson('/api/v1/extensions/files/config', [
        'max_file_size_kb' => 0,
    ], [
        'Accept' => 'application/vnd.api+json',
    ])->assertStatus(422);

    $this->putJson('/api/v1/extensions/files/config', [
        'unknown_setting' => true,
    ], [
        'Accept' => 'application/vnd.api+json',
    ])->assertStatus(422);
});

it('saves only declared values in the lyrics public provider allowlist', function () {
    // The string-array setting validates provider IDs on each item, not against the array itself.
    $user = User::factory()->create();
    $user->givePermissionTo('system.extensions.manage');
    $this->actingAs($user);

    $this->putJson('/api/v1/extensions/lyrics/config', [
        'public_provider_allowlist' => ['lrclib'],
    ], [
        'Accept' => 'application/vnd.api+json',
    ])
        ->assertOk()
        ->assertJsonPath('data.values.public_provider_allowlist', ['lrclib']);

    $this->putJson('/api/v1/extensions/lyrics/config', [
        'public_provider_allowlist' => ['unverified-provider'],
    ], [
        'Accept' => 'application/vnd.api+json',
    ])->assertUnprocessable();

    expect(app(ExtensionConfigurationRepositoryInterface::class)->load('lyrics')['public_provider_allowlist'])
        ->toBe(['lrclib']);
});
