<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Controllers;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use LaravelJsonApi\Laravel\Http\Controllers\JsonApiController;
use LaravelJsonApi\Laravel\Http\Requests\ResourceRequest;

/**
 * Handles JSON:API user management requests.
 */
final class UserController extends JsonApiController
{
    public function created(User $user): void
    {
        $user->syncRoles($user->roles);
    }

    public function updated(User $user): void
    {
        if ($user->relationLoaded('roles')) {
            $user->syncRoles($user->getRelation('roles'));
        }
    }

    public function updatedRoles(User $user, iterable $roles): void
    {
        $user->syncRoles($roles);
    }

    /**
     * Guard: the last administrator cannot lose the admin role, otherwise
     * nobody could manage users and roles anymore.
     *
     * @param  ResourceRequest  $request  relationship request carrying the new roles linkage
     */
    public function updatingRoles(User $user, ResourceRequest $request): void
    {
        $adminRole = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();

        if ($adminRole === null || ! $user->hasRole('admin')) {
            return;
        }

        $requestedIds = collect((array) $request->input('data', []))
            ->pluck('id')
            ->map(static fn ($id): string => (string) $id);

        if ($requestedIds->contains((string) $adminRole->getKey())) {
            return;
        }

        if ($this->isLastAdministrator($user)) {
            throw ValidationException::withMessages([
                'roles' => ['The last administrator cannot lose the admin role.'],
            ]);
        }
    }

    public function deleting(User $user, ResourceRequest $request): void
    {
        if ($request->user()?->is($user)) {
            throw ValidationException::withMessages([
                'id' => ['You cannot delete your own account.'],
            ]);
        }

        if ($this->isLastAdministrator($user)) {
            throw ValidationException::withMessages([
                'id' => ['The last administrator cannot be deleted.'],
            ]);
        }
    }

    private function isLastAdministrator(User $user): bool
    {
        return $user->hasRole('admin')
            && User::role('admin')->count() <= 1;
    }
}
