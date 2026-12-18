<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

$jsonApiHeaders = [
    'Accept' => 'application/vnd.api+json',
    'Content-Type' => 'application/vnd.api+json',
];

it('forbids every role and permission endpoint to an authenticated account without permissions', function () use ($jsonApiHeaders) {
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $permission = Permission::create(['name' => 'gallery.photos.manage', 'guard_name' => 'web']);
    $this->actingAs(userWithPermissions());

    $this->json('GET', '/api/v1/roles', [], $jsonApiHeaders)->assertForbidden();
    $this->json('GET', "/api/v1/roles/{$role->id}", [], $jsonApiHeaders)->assertForbidden();
    $this->json('POST', '/api/v1/roles', [
        'data' => ['type' => 'roles', 'attributes' => ['name' => 'rogue']],
    ], $jsonApiHeaders)->assertForbidden();
    $this->json('PATCH', "/api/v1/roles/{$role->id}/relationships/permissions", [
        'data' => [['type' => 'permissions', 'id' => (string) $permission->id]],
    ], $jsonApiHeaders)->assertForbidden();
    $this->json('DELETE', "/api/v1/roles/{$role->id}", [], $jsonApiHeaders)->assertForbidden();

    $this->json('GET', '/api/v1/permissions', [], $jsonApiHeaders)->assertForbidden();
    $this->json('POST', '/api/v1/permissions', [
        'data' => ['type' => 'permissions', 'attributes' => ['name' => 'rogue.permission']],
    ], $jsonApiHeaders)->assertForbidden();
    $this->json('DELETE', "/api/v1/permissions/{$permission->id}", [], $jsonApiHeaders)->assertForbidden();

    expect(Role::query()->where('name', 'rogue')->exists())->toBeFalse()
        ->and($role->fresh()->permissions)->toHaveCount(0);
});

it('lets roles.view read roles and permissions but not modify them', function () use ($jsonApiHeaders) {
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $permission = Permission::create(['name' => 'gallery.photos.manage', 'guard_name' => 'web']);
    $this->actingAs(userWithPermissions(['roles.view']));

    $this->json('GET', '/api/v1/roles', [], $jsonApiHeaders)->assertOk();
    $this->json('GET', "/api/v1/roles/{$role->id}/relationships/permissions", [], $jsonApiHeaders)->assertOk();
    $this->json('GET', '/api/v1/permissions', [], $jsonApiHeaders)->assertOk();

    $this->json('POST', '/api/v1/roles', [
        'data' => ['type' => 'roles', 'attributes' => ['name' => 'rogue']],
    ], $jsonApiHeaders)->assertForbidden();
    $this->json('PATCH', "/api/v1/roles/{$role->id}/relationships/permissions", [
        'data' => [['type' => 'permissions', 'id' => (string) $permission->id]],
    ], $jsonApiHeaders)->assertForbidden();
    $this->json('DELETE', "/api/v1/roles/{$role->id}", [], $jsonApiHeaders)->assertForbidden();
});

it('lets roles.manage write roles but requires roles.delete to delete them', function () use ($jsonApiHeaders) {
    $this->actingAs(userWithPermissions(['roles.view', 'roles.manage']));

    $created = $this->json('POST', '/api/v1/roles', [
        'data' => ['type' => 'roles', 'attributes' => ['name' => 'support']],
    ], $jsonApiHeaders)->assertCreated();

    $this->json('DELETE', '/api/v1/roles/' . $created->json('data.id'), [], $jsonApiHeaders)->assertForbidden();
});
