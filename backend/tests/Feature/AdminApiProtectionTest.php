<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminApiProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/admin/dashboard')
            ->assertStatus(401)
            ->assertJson([
                'ok' => false,
                'message' => 'Unauthorized',
            ]);
    }

    public function test_admin_dashboard_rejects_non_admin_users(): void
    {
        [$user, $token] = $this->createUserWithRole('user');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/dashboard')
            ->assertStatus(403)
            ->assertJson([
                'ok' => false,
                'message' => 'Forbidden',
            ]);
    }

    public function test_admin_dashboard_allows_admin_users(): void
    {
        [$user, $token] = $this->createUserWithRole('admin');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'counts',
                'revenue',
                'chartData',
                'topProducts',
                'lowStock',
            ]);
    }

    private function createUserWithRole(string $role): array
    {
        $user = User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.Str::random(6).'@rouh.test',
            'password' => 'secret123',
        ]);

        DB::table('profiles')->insert([
            'id' => (string) $user->id,
            'full_name' => $user->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_roles')->insert([
            'user_id' => (string) $user->id,
            'role' => $role,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = Str::random(64);

        DB::table('api_tokens')->insert([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $token];
    }
}
