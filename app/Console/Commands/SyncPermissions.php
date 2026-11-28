<?php

namespace App\Console\Commands;

use App\Support\PermissionRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('permissions:sync
    {--reset : Reset the default system roles to the permissions defined in config/permissions.php}
    {--prune : Delete permissions that are no longer defined in the config}')]
#[Description('Create the permissions and default roles from config/permissions.php')]
class SyncPermissions extends Command
{
    public function handle(PermissionRegistry $registry): int
    {
        if ($this->option('reset') && ! $this->confirm('Reset every system role to its default permissions? Changes made in the Roles screen will be lost.', ! $this->input->isInteractive())) {
            return self::FAILURE;
        }

        $stats = $registry->sync((bool) $this->option('reset'), (bool) $this->option('prune'));

        $this->table(['Result', 'Count'], collect($stats)->map(fn (int $n, string $k) => [str_replace('_', ' ', $k), $n])->values()->all());

        return self::SUCCESS;
    }
}
