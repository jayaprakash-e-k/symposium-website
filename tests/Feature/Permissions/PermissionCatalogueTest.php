<?php

namespace Tests\Feature\Permissions;

use App\Enums\Role as RoleEnum;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_permission_has_a_known_group_label_and_description(): void
    {
        $groups = array_keys(config('permissions.groups'));

        foreach (config('permissions.permissions') as $name => $meta) {
            $this->assertMatchesRegularExpression('/^[a-z_]+\.[a-z_]+$/', $name);
            $this->assertContains($meta['group'], $groups, "{$name} uses unknown group");
            $this->assertNotEmpty($meta['label'], "{$name} has no label");
            $this->assertNotEmpty($meta['description'], "{$name} has no description");
        }
    }

    public function test_every_permission_checked_in_code_is_defined_in_the_config(): void
    {
        $defined = array_keys(config('permissions.permissions'));
        $used = [];

        foreach (File::allFiles([app_path(), resource_path('views')]) as $file) {
            preg_match_all("/(?:can|cannot|hasPermissionTo|authorize|@can)\\(\\s*'([a-z_]+\\.[a-z_]+)'/", $file->getContents(), $matches);
            foreach ($matches[1] as $permission) {
                $used[$permission][] = $file->getRelativePathname();
            }
        }

        $this->assertNotEmpty($used);

        foreach ($used as $permission => $files) {
            $this->assertContains($permission, $defined, "Permission '{$permission}' used in ".implode(', ', array_unique($files)).' is not defined in config/permissions.php');
        }
    }

    public function test_default_roles_are_seeded_with_their_configured_permissions(): void
    {
        $registry = app(PermissionRegistry::class);

        $this->assertSame(count(config('permissions.permissions')), Permission::query()->count());

        foreach (config('permissions.roles') as $name => $definition) {
            $role = Role::findByName($name);
            $this->assertTrue((bool) $role->is_system);
            $this->assertEqualsCanonicalizing($registry->expand($definition['permissions']), $role->permissions->pluck('name')->all(), "Role {$name}");
        }
    }

    public function test_sync_preserves_admin_changes_unless_reset(): void
    {
        $registry = app(PermissionRegistry::class);
        $coordinator = Role::findByName(RoleEnum::Coordinator->value);
        $coordinator->givePermissionTo('payments.view');

        $registry->sync();
        $this->assertTrue($coordinator->fresh()->hasPermissionTo('payments.view'), 'sync must not undo UI changes');

        $registry->sync(resetRoles: true);
        $this->assertFalse($coordinator->fresh()->hasPermissionTo('payments.view'));
    }

    public function test_sync_grants_newly_added_defaults_once_without_restoring_removed_ones(): void
    {
        $registry = app(PermissionRegistry::class);
        $coordinator = Role::findByName(RoleEnum::Coordinator->value);

        // An admin removed a default permission in the Roles screen: later syncs keep it removed.
        $coordinator->revokePermissionTo('feedback.view');
        $registry->sync();
        $this->assertFalse($coordinator->fresh()->hasPermissionTo('feedback.view'));

        // An update adds a new default permission to the role: the next sync grants it once.
        config([
            'permissions.permissions' => [...config('permissions.permissions'), 'reports.new_widget' => ['group' => 'reports', 'label' => 'New widget', 'description' => 'Added in an update.']],
            'permissions.roles.coordinator.permissions' => [...config('permissions.roles.coordinator.permissions'), 'reports.new_widget'],
        ]);
        $stats = $registry->sync();

        $this->assertGreaterThanOrEqual(1, $stats['new_defaults_granted'], 'roles with reports.* receive it too');
        $this->assertTrue($coordinator->fresh()->hasPermissionTo('reports.new_widget'));

        $coordinator->revokePermissionTo('reports.new_widget');
        $registry->sync();
        $this->assertFalse($coordinator->fresh()->hasPermissionTo('reports.new_widget'), 'a granted default is not re-added after removal');
    }

    public function test_super_admin_holds_every_permission_but_model_rules_still_apply(): void
    {
        $super = User::factory()->superAdmin()->create();

        foreach (array_keys(config('permissions.permissions')) as $permission) {
            $this->assertTrue($super->can($permission), $permission);
        }

        $event = EventRegistration::factory()->create()->event;
        $this->assertFalse($super->can('delete', $event), 'events with registrations stay undeletable');
    }

    public function test_participants_have_no_staff_permissions(): void
    {
        $participant = Participant::factory()->create()->user;

        foreach (array_keys(config('permissions.permissions')) as $permission) {
            $this->assertFalse($participant->can($permission), $permission);
        }

        $this->assertFalse($participant->canAccessPanel(filament()->getDefaultPanel()));
    }

    public function test_event_coordinator_is_scoped_to_assigned_events(): void
    {
        $coordinator = Coordinator::factory()->create();
        $mine = Event::factory()->create();
        $other = Event::factory()->create();
        $coordinator->events()->attach($mine);
        $user = $coordinator->user;

        $this->assertTrue($user->can('update', $mine));
        $this->assertFalse($user->can('update', $other));
        $this->assertFalse($user->can('view', EventRegistration::factory()->for($other)->create()));

        $paper = PaperSubmission::query()->create([
            'event_registration_id' => EventRegistration::factory()->for($other)->create()->id,
            'event_id' => $other->id, 'title' => 'T', 'abstract' => 'A',
        ]);
        $this->assertFalse($user->can('review', $paper));
        $this->assertFalse($user->can('download', $paper));
    }

    public function test_overall_coordinator_manages_all_events_but_not_settings_or_roles(): void
    {
        $user = Coordinator::factory()->overall()->create()->user;

        $this->assertTrue($user->canManageAllEvents());
        $this->assertTrue($user->can('update', Event::factory()->create()));
        $this->assertFalse($user->can('settings.payments'));
        $this->assertFalse($user->can('roles.manage'));
    }

    public function test_a_custom_role_grants_exactly_its_permissions(): void
    {
        $role = Role::create(['name' => 'help-desk', 'guard_name' => 'web']);
        $role->givePermissionTo(['panel.access', 'payments.record']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->assertTrue($user->can('payments.record'));
        $this->assertFalse($user->can('payments.view'));
        $this->assertFalse($user->can('events.update'));
        $this->assertTrue($user->canAccessPanel(filament()->getDefaultPanel()));
    }

    public function test_role_policy_protects_system_and_super_admin_roles(): void
    {
        $super = User::factory()->superAdmin()->create();
        $custom = Role::create(['name' => 'volunteer', 'guard_name' => 'web']);

        $this->assertFalse($super->can('update', Role::findByName(RoleEnum::SuperAdmin->value)));
        $this->assertTrue($super->can('update', Role::findByName(RoleEnum::Admin->value)));
        $this->assertFalse($super->can('delete', Role::findByName(RoleEnum::Coordinator->value)));
        $this->assertTrue($super->can('delete', $custom));

        $this->assertFalse(User::factory()->admin()->create()->can('update', $custom), 'admins cannot manage roles by default');
    }

    public function test_sync_command_runs(): void
    {
        $this->artisan('permissions:sync')->assertSuccessful();
    }
}
