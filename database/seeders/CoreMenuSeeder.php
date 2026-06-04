<?php

namespace Database\Seeders;

use App\Support\Builder\BuilderNavigation;
use Illuminate\Database\Seeder;

class CoreMenuSeeder extends Seeder
{
    /**
     * Seed locked core menu entries used by the DB-driven sidebar.
     */
    public function run(): void
    {
        BuilderNavigation::syncCoreMenusWhenReady();
    }
}
