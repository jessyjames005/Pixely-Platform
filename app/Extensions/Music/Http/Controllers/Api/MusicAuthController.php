<?php

/**
 * Handles Music extension user registration and authentication endpoints.
 */

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use App\Extensions\Music\Models\MusicUser;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class MusicAuthController
{
    /**
     * Registers a Pixely Music listener.
     *
     * Signing in goes through the platform authentication (Sanctum), which only
     * knows core users, so registering must create a real user account. The
     * MusicUser row is the extension profile attached to it (role, status).
     * Credentials live on the core user only.
     */
    public function register(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('music_users', 'email'),
            ],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ])->validate();

        $musicUser = DB::transaction(static function () use ($data): MusicUser {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            return MusicUser::create([
                'user_id' => $user->getKey(),
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => 'listener',
                'status' => 'active',
            ]);
        });

        return response()->json([
            'message' => 'Registration successful.',
            'data' => $musicUser,
        ], 201);
    }
}
