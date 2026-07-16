<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiTokenAuth
{
    public function resolveUser(Request $request): ?object
    {
        $bearer = $request->bearerToken();
        if (!$bearer) {
            return null;
        }

        $tokenHash = hash('sha256', $bearer);

        $row = DB::table('api_tokens')
            ->join('users', 'users.id', '=', 'api_tokens.user_id')
            ->select([
                'users.id',
                'users.email',
                'users.name',
                'api_tokens.token_hash',
            ])
            ->where('api_tokens.token_hash', $tokenHash)
            ->first();

        return $row ?: null;
    }

    public function touchToken(string $tokenHash): void
    {
        DB::table('api_tokens')->where('token_hash', $tokenHash)->update([
            'last_used_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function deleteToken(string $tokenHash): void
    {
        DB::table('api_tokens')->where('token_hash', $tokenHash)->delete();
    }

    public function isAdmin(string $userId): bool
    {
        return DB::table('user_roles')
            ->where('user_id', $userId)
            ->where('role', 'admin')
            ->exists();
    }
}
