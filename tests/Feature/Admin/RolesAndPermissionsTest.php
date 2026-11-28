<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Coordinators\Pages\EditCoordinator;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Widgets\LatestRegistrationsWidget;
use App\Filament\Widgets\RegistrationsPerEventChart;
use App\Filament\Widgets\SymposiumStatsWidget;
use App\Filament\Widgets\UpcomingEventsWidget;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\User;
use App\Settings\SetupSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);

        Mail::fake();
        Notification::fake();

        $this->superAdmin = User::factory()->superAdmin()->create()->refresh();
    }

    private function role(string $name): Role
    {
        return Role::findByName($name, 'web');
    }

    public function test_super_admin_can_open_the_access_screens(): void
    {
        $this->actingAs($this->superAdmin);

        foreach (['/admin/roles', '/admin/roles/create', '/admin/staff', '/admin/staff/create', "/admin/roles/{$this->role('admin')->id}", "/admin/roles/{$this->role('coordinator')->id}/edit"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_role_editor_saves_grouped_permissions(): void
    {
        $this->actingAs($this->superAdmin);
        $role = $this->role('coordinator');

        Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->assertFormSet(['permissions_papers' => ['papers.view', 'papers.download', 'papers.review', 'papers.export']])
            ->fillForm([
                'permissions_papers' => ['papers.view'],
                'permissions_payments' => ['payments.view', 'payments.record'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('papers.view'));
        $this->assertFalse($role->hasPermissionTo('papers.review'));
        $this->assertTrue($role->hasPermissionTo('payments.view'));
        $this->assertTrue($role->hasPermissionTo('events.view'), 'untouched groups keep their permissions');
        $this->assertSame('coordinator', $role->name, 'system role keys never change');
    }

    public function test_super_admin_role_cannot_be_edited_and_system_roles_cannot_be_deleted(): void
    {
        $this->actingAs($this->superAdmin);

        $this->get("/admin/roles/{$this->role('super-admin')->id}/edit")->assertForbidden();
        $this->get("/admin/roles/{$this->role('super-admin')->id}")->assertOk();

        $this->assertFalse($this->superAdmin->can('delete', $this->role('coordinator')));
        $this->assertFalse($this->superAdmin->can('delete', $this->role('participant')));
    }

    public function test_custom_role_grants_exactly_its_permissions(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'help-desk',
                'description' => 'Registration desk volunteers',
                'permissions_dashboard' => ['panel.access'],
                'permissions_participants' => ['participants.view', 'participants.create'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = $this->role('help-desk');
        $this->assertFalse((bool) $role->is_system);
        $this->assertEqualsCanonicalizing(['panel.access', 'participants.view', 'participants.create'], $role->permissions->pluck('name')->all());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Desk Volunteer',
                'email' => 'desk@example.com',
                'is_active' => true,
                'roles' => ['help-desk'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $desk = User::query()->where('email', 'desk@example.com')->firstOrFail();
        $this->assertTrue($desk->hasRole('help-desk'));

        $this->actingAs($desk->refresh());
        $this->get('/admin/participants')->assertOk();
        $this->get('/admin/events')->assertForbidden();
        $this->get('/admin/payments')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/settings/branding')->assertForbidden();

        // A custom role that is unused can be deleted; once assigned it cannot.
        $this->assertFalse($this->superAdmin->can('delete', $role));
    }

    public function test_invalid_role_keys_are_rejected(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'Help Desk!'])
            ->call('create')
            ->assertHasFormErrors(['name']);

        Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'admin'])
            ->call('create')
            ->assertHasFormErrors(['name']);
    }

    public function test_user_without_a_permission_cannot_open_that_area(): void
    {
        $role = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $role->syncPermissions(['panel.access', 'events.view', 'events.manage_all']);
        $user = User::factory()->create();
        $user->assignRole('viewer');

        $this->actingAs($user->refresh());
        $this->get('/admin/events')->assertOk();
        $this->get('/admin/events/create')->assertForbidden();
        $this->get('/admin/participants')->assertForbidden();
        $this->get('/admin/staff')->assertForbidden();
    }

    public function test_coordinator_without_manage_all_is_still_scoped(): void
    {
        $coordinator = Coordinator::factory()->create();
        [$own, $other] = Event::factory()->count(2)->create();
        $coordinator->events()->attach($own);
        $otherRegistration = EventRegistration::factory()->for($other)->create();

        $this->role('coordinator')->givePermissionTo(['registrations.delete', 'papers.review']);

        $this->actingAs($coordinator->user->refresh());
        $this->assertFalse($coordinator->user->canManageEvent($other));
        $this->assertFalse($coordinator->user->can('delete', $otherRegistration));
        $this->get('/admin/event-registrations')->assertOk()->assertDontSee($otherRegistration->leader->code);
    }

    public function test_last_super_admin_cannot_be_demoted_or_deactivated(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(EditUser::class, ['record' => $this->superAdmin->getKey()])
            ->fillForm(['roles' => ['admin'], 'is_active' => false])
            ->call('save');

        $this->superAdmin->refresh();
        $this->assertTrue($this->superAdmin->isSuperAdmin());
        $this->assertTrue($this->superAdmin->is_active);
    }

    public function test_admins_cannot_grant_super_admin_or_edit_super_admins(): void
    {
        $admin = User::factory()->admin()->create()->refresh();
        $admin->givePermissionTo('users.manage');
        $staff = User::factory()->admin()->create();

        $this->actingAs($admin->refresh());

        $this->get("/admin/staff/{$this->superAdmin->id}/edit")->assertForbidden();

        Livewire::test(EditUser::class, ['record' => $staff->getKey()])
            ->fillForm(['roles' => ['super-admin']])
            ->call('save');

        $this->assertFalse($staff->refresh()->isSuperAdmin());
    }

    public function test_changing_a_coordinators_role_widens_their_scope(): void
    {
        $coordinator = Coordinator::factory()->create();
        Event::factory()->count(2)->create();

        $this->actingAs($this->superAdmin);

        Livewire::test(EditCoordinator::class, ['record' => $coordinator->getKey()])
            ->fillForm(['role' => 'overall-coordinator'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($coordinator->user->refresh()->canManageAllEvents());
    }

    public function test_staff_list_excludes_participants(): void
    {
        $participant = Participant::factory()->create();

        $this->actingAs($this->superAdmin);
        $this->get('/admin/staff')->assertOk()->assertDontSee($participant->user->email);
        $this->get("/admin/staff/{$participant->user_id}/edit")->assertNotFound();
    }

    public function test_dashboard_widgets_render_for_scoped_and_unscoped_staff(): void
    {
        EventRegistration::factory()->count(2)->create();

        foreach ([$this->superAdmin, Coordinator::factory()->create()->user->refresh()] as $user) {
            $this->actingAs($user);

            foreach ([
                SymposiumStatsWidget::class,
                RegistrationsPerEventChart::class,
                UpcomingEventsWidget::class,
                LatestRegistrationsWidget::class,
            ] as $widget) {
                Livewire::test($widget)->assertOk();
            }
        }

        $this->actingAs($this->superAdmin)->get('/admin')->assertOk()->assertSee('Overview');
    }
}
