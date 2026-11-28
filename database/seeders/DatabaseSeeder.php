<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Fresh install: roles/permissions and the first super admin only.
     * The rest is configured in the setup wizard. Demo data: `php artisan db:seed --class=DemoSeeder`.
     */
    public function run(): void
    {
        $this->call([RoleSeeder::class, AdminSeeder::class]);
    }
}
