<?php

/**
 * Handles Music extension user registration and authentication endpoints.
 */

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use App\Extensions\Music\Models\MusicUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

final class MusicAuthController
{
    public function register(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:music_users,email'],
            'password' => ['required', 'string', 'min:6'],
        ])->validate();

        $musicUser = MusicUser::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'listener',
            'status' => 'active',
        ]);

        return response()->json([
            'message' => 'Registration successful.',
            'data' => $musicUser,
        ], 201);
    }
}
