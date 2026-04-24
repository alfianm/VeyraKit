<?php

namespace Database\Seeders;

use App\Support\Access;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed the application's roles and permissions.
     */
    public function run(): void
    {
        Access::sync();
    }
}
