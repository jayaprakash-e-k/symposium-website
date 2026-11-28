<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records which default permissions (config/permissions.php) each system role has been offered,
     * so `permissions:sync` grants newly added defaults once and never re-grants ones an admin removed.
     */
    public function up(): void
    {
        Schema::create('role_default_permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('role');
            $table->string('permission');
            $table->timestamp('offered_at')->nullable();
            $table->unique(['role', 'permission']);
        });

        // Existing installs: a role was given its defaults when it was created, so every permission
        // that already existed at that moment counts as offered. Later permissions are granted by the next sync.
        $roles = DB::table('roles')->where('guard_name', 'web')->get(['name', 'created_at']);
        $permissions = DB::table('permissions')->where('guard_name', 'web')->get(['name', 'created_at']);
        $now = now();

        foreach ($roles as $role) {
            $rows = $permissions
                ->filter(fn ($permission): bool => $permission->created_at !== null && $role->created_at !== null && $permission->created_at <= $role->created_at)
                ->map(fn ($permission): array => ['role' => $role->name, 'permission' => $permission->name, 'offered_at' => $now])
                ->values()->all();

            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('role_default_permissions')->insertOrIgnore($chunk);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_default_permissions');
    }
};
