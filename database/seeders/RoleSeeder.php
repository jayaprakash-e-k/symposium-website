<?php

namespace Database\Seeders;

use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Permissions and default roles come from config/permissions.php.
     */
    public function run(PermissionRegistry $registry): void
    {
        $registry->sync();
    }
}
