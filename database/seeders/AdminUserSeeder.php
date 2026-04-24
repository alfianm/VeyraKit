<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Access;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the application's default admin user.
     */
    public function run(): void
    {
        Access::sync();

        $user = User::query()->updateOrCreate(
            ['email' => Str::lower((string) env('ADMIN_USER_EMAIL', 'admin@example.com'))],
            [
                'name' => (string) env('ADMIN_USER_NAME', 'Administrator'),
                'password' => (string) env('ADMIN_USER_PASSWORD', 'password'),
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles([Access::ROLE_ADMIN]);
    }
}
