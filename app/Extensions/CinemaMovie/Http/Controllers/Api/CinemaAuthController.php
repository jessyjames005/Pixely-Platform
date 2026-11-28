<?php

/**
 * Handles CinemaMovie extension user registration and authentication endpoints.
 */

declare(strict_types=1);

namespace App\Extensions\CinemaMovie\Http\Controllers\Api;

use App\Extensions\CinemaMovie\Models\CinemaUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

final class CinemaAuthController
{
    public function register(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:cinema_users,email'],
            'password' => ['required', 'string', 'min:6'],
        ])->validate();

        $cinemaUser = CinemaUser::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'viewer',
            'status' => 'active',
        ]);

        return response()->json([
            'message' => 'Registration successful.',
            'data' => $cinemaUser,
        ], 201);
    }
}
