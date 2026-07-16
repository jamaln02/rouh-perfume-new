<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('rouh:create-admin {--email=admin@rouh.local} {--name=Rouh Admin} {--password=secret123}', function () {
    $user = User::query()->updateOrCreate(
        ['email' => (string) $this->option('email')],
        [
            'name' => (string) $this->option('name'),
            'password' => Hash::make((string) $this->option('password')),
        ]
    );

    DB::table('profiles')->updateOrInsert(
        ['id' => (string) $user->id],
        [
            'full_name' => (string) $this->option('name'),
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

    $this->info('Admin user ready: '.$user->email.' (ID '.$user->id.')');
})->purpose('Create or update a Rouh admin user');
