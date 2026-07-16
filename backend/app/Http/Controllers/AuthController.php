<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ApiTokenAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private readonly ApiTokenAuth $auth)
    {
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => $validated['password'],
        ]);

        DB::table('profiles')->updateOrInsert(
            ['id' => (string) $user->id],
            [
                'full_name' => $user->name,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('user_roles')->updateOrInsert(
            ['user_id' => (string) $user->id],
            [
                'role' => 'user',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $plainToken = Str::random(64);
        DB::table('api_tokens')->insert([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainToken),
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'token' => $plainToken,
            'user' => [
                'id' => (string) $user->id,
                'email' => $user->email,
                'name' => $user->name,
            ],
            'isAdmin' => false,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', strtolower($validated['email']))->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        $plainToken = Str::random(64);
        DB::table('api_tokens')->insert([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainToken),
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'token' => $plainToken,
            'user' => [
                'id' => (string) $user->id,
                'email' => $user->email,
                'name' => $user->name,
            ],
            'isAdmin' => $this->auth->isAdmin((string) $user->id),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->auth->resolveUser($request);

        if (!$user || !isset($user->token_hash)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $this->auth->touchToken((string) $user->token_hash);

        return response()->json([
            'ok' => true,
            'user' => [
                'id' => (string) $user->id,
                'email' => $user->email,
                'name' => $user->name,
            ],
            'isAdmin' => $this->auth->isAdmin((string) $user->id),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $this->auth->resolveUser($request);

        if ($user && isset($user->token_hash)) {
            $this->auth->deleteToken((string) $user->token_hash);
        }

        return response()->json(['ok' => true]);
    }
}
