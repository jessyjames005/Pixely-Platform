<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

$jsonApiHeaders = [
    'Accept' => 'application/vnd.api+json',
    'Content-Type' => 'application/vnd.api+json',
];

$newUserDocument = static fn (array $relationships = []): array => [
    'data' => array_filter([
        'type' => 'users',
        'attributes' => [
            'name' => 'New User',
            'email' => 'new.user@example.test',
            'password' => 'password-123',
        ],
        'relationships' => $relationships ?: null,
    ]),
];

it('forbids every user endpoint to an authenticated account without permissions', function () use ($jsonApiHeaders, $newUserDocument) {
    $target = User::factory()->create();
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $this->actingAs(userWithPermissions());

    $this->json('GET', '/api/v1/users', [], $jsonApiHeaders)->assertForbidden();
    $this->json('GET', "/api/v1/users/{$target->id}", [], $jsonApiHeaders)->assertForbidden();
    $this->json('POST', '/api/v1/users', $newUserDocument(), $jsonApiHeaders)->assertForbidden();
    $this->json('PATCH', "/api/v1/users/{$target->id}", [
        'data' => ['type' => 'users', 'id' => (string) $target->id, 'attributes' => ['name' => 'Hacked']],
    ], $jsonApiHeaders)->assertForbidden();
    $this->json('DELETE', "/api/v1/users/{$target->id}", [], $jsonApiHeaders)->assertForbidden();
    $this->json('GET', "/api/v1/users/{$target->id}/relationships/roles", [], $jsonApiHeaders)->assertForbidden();
    $this->json('PATCH', "/api/v1/users/{$target->id}/relationships/roles", [
        'data' => [['type' => 'roles', 'id' => (string) $role->id]],
    ], $jsonApiHeaders)->assertForbidden();

    expect(User::query()->whereKey($target->id)->value('name'))->not->toBe('Hacked')
        ->and($target->fresh()->hasRole('editor'))->toBeFalse();
});

it('prevents a plain account from granting itself the admin role', function () use ($jsonApiHeaders) {
    $admin = Role::create(['name' => 'admin', 'guard_name' => 'web']);
    $attacker = userWithPermissions();
    $this->actingAs($attacker);

    $this->json('PATCH', "/api/v1/users/{$attacker->id}/relationships/roles", [
        'data' => [['type' => 'roles', 'id' => (string) $admin->id]],
    ], $jsonApiHeaders)->assertForbidden();

    $this->json('PATCH', "/api/v1/users/{$attacker->id}", [
        'data' => [
            'type' => 'users',
            'id' => (string) $attacker->id,
            'relationships' => ['roles' => ['data' => [['type' => 'roles', 'id' => (string) $admin->id]]]],
        ],
    ], $jsonApiHeaders)->assertForbidden();

    expect($attacker->fresh()->hasRole('admin'))->toBeFalse();
});

it('lets users.view read users but nothing else', function () use ($jsonApiHeaders, $newUserDocument) {
    $target = User::factory()->create();
    $this->actingAs(userWithPermissions(['users.view']));

    $this->json('GET', '/api/v1/users', [], $jsonApiHeaders)->assertOk();
    $this->json('GET', "/api/v1/users/{$target->id}", [], $jsonApiHeaders)->assertOk();
    $this->json('GET', "/api/v1/users/{$target->id}/relationships/roles", [], $jsonApiHeaders)->assertOk();

    $this->json('POST', '/api/v1/users', $newUserDocument(), $jsonApiHeaders)->assertForbidden();
    $this->json('DELETE', "/api/v1/users/{$target->id}", [], $jsonApiHeaders)->assertForbidden();
});

it('requires roles.manage on top of users.manage to change roles', function () use ($jsonApiHeaders, $newUserDocument) {
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $target = User::factory()->create();
    $this->actingAs(userWithPermissions(['users.view', 'users.manage']));

    // Attribute-only writes are allowed with users.manage.
    $this->json('POST', '/api/v1/users', $newUserDocument(), $jsonApiHeaders)->assertCreated();
    $this->json('PATCH', "/api/v1/users/{$target->id}", [
        'data' => ['type' => 'users', 'id' => (string) $target->id, 'attributes' => ['name' => 'Renamed']],
    ], $jsonApiHeaders)->assertOk();

    // Any attempt to touch roles is refused, through the dedicated endpoint...
    $this->json('PATCH', "/api/v1/users/{$target->id}/relationships/roles", [
        'data' => [['type' => 'roles', 'id' => (string) $role->id]],
    ], $jsonApiHeaders)->assertForbidden();

    // ...or smuggled inside the user document.
    $this->json('PATCH', "/api/v1/users/{$target->id}", [
        'data' => [
            'type' => 'users',
            'id' => (string) $target->id,
            'relationships' => ['roles' => ['data' => [['type' => 'roles', 'id' => (string) $role->id]]]],
        ],
    ], $jsonApiHeaders)->assertForbidden();

    expect($target->fresh()->hasRole('editor'))->toBeFalse();
});

it('allows role assignment with users.manage and roles.manage', function () use ($jsonApiHeaders) {
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $target = User::factory()->create();
    $this->actingAs(userWithPermissions(['users.view', 'users.manage', 'roles.manage']));

    $this->json('PATCH', "/api/v1/users/{$target->id}/relationships/roles", [
        'data' => [['type' => 'roles', 'id' => (string) $role->id]],
    ], $jsonApiHeaders)->assertOk();

    expect($target->fresh()->hasRole('editor'))->toBeTrue();
});

it('protects the last administrator from deletion and from losing the admin role', function () use ($jsonApiHeaders) {
    $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
    $editorRole = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $lastAdmin = User::factory()->create();
    $lastAdmin->assignRole('admin');
    $this->actingAs(apiAdminUser());

    $this->json('DELETE', "/api/v1/users/{$lastAdmin->id}", [], $jsonApiHeaders)->assertUnprocessable();
    $this->json('PATCH', "/api/v1/users/{$lastAdmin->id}/relationships/roles", [
        'data' => [['type' => 'roles', 'id' => (string) $editorRole->id]],
    ], $jsonApiHeaders)->assertUnprocessable();

    expect($lastAdmin->fresh()->hasRole('admin'))->toBeTrue();

    // With a second administrator, the guard no longer applies.
    $second = User::factory()->create();
    $second->assignRole('admin');

    $this->json('PATCH', "/api/v1/users/{$lastAdmin->id}/relationships/roles", [
        'data' => [['type' => 'roles', 'id' => (string) $editorRole->id]],
    ], $jsonApiHeaders)->assertOk();

    expect($lastAdmin->fresh()->hasRole('admin'))->toBeFalse()
        ->and(User::role('admin')->count())->toBe(1);
});
