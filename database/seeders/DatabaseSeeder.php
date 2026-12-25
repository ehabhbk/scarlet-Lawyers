<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe baseline: roles, permissions, chart of accounts, settings.
 * Demo records are loaded only via: php artisan db:seed --class=DemoDataSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ChartOfAccountsSeeder::class,
        ]);
    }
}
