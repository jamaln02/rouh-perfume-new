<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'admin@rouh.local'],
            [
                'name' => 'Rouh Admin',
                'password' => Hash::make('secret123'),
            ]
        );

        DB::table('profiles')->updateOrInsert(
            ['id' => (string) $user->id],
            [
                'full_name' => 'Rouh Admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('user_roles')->updateOrInsert(
            ['user_id' => (string) $user->id],
            [
                'role' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
