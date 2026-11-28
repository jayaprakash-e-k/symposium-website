<?php

namespace Tests\Feature\Audit;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Listeners\Audit\RecordAccessChange;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\User;
use App\Settings\PaymentSettings;
use App\Settings\SymposiumSettings;
use App\Support\AuditLogger;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_model_changes_are_recorded_with_only_the_changed_values(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $event = Event::factory()->create(['name' => 'Code Sprint', 'venue' => 'Hall A']);
        $created = Activity::query()->where('subject_type', $event->getMorphClass())->where('event', 'created')->sole();
        $this->assertSame('Event created', $created->description);
        $this->assertTrue($created->causer->is($admin));
        $this->assertSame('Code Sprint', $created->properties['attributes']['name']);

        $event->update(['venue' => 'Hall B']);

        $updated = Activity::query()->where('subject_type', $event->getMorphClass())->where('event', 'updated')->sole();
        $this->assertSame(['venue' => 'Hall A'], $updated->properties['old']);
        $this->assertSame(['venue' => 'Hall B'], $updated->properties['attributes']);
        $this->assertSame('127.0.0.1', $updated->properties['ip']);

        // Saving without changes records nothing.
        $event->touch();
        $this->assertSame(1, Activity::query()->where('subject_type', $event->getMorphClass())->where('event', 'updated')->count());
    }

    public function test_passwords_and_two_factor_secrets_are_never_stored(): void
    {
        $user = User::factory()->admin()->create(['password' => 'first-password']);
        $user->update(['password' => 'Another-Secret-1', 'name' => 'Renamed']);
        $user->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();

        $json = Activity::query()->get()->toJson();
        $this->assertStringNotContainsString('first-password', $json);
        $this->assertStringNotContainsString('Another-Secret-1', $json);
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', $json);
        $this->assertStringNotContainsString($user->password, $json);

        $update = Activity::query()->where('subject_id', $user->id)->where('event', 'updated')->sole();
        $this->assertSame(['name'], array_keys($update->properties['attributes']));
        $this->assertTrue(Activity::query()->where('event', 'password_changed')->where('subject_id', $user->id)->exists());
        $this->assertTrue(Activity::query()->where('event', 'two_factor_enabled')->where('subject_id', $user->id)->exists());

        $this->assertSame(['token' => AuditLogger::REDACTED, 'nested' => ['client_secret' => AuditLogger::REDACTED, 'name' => 'ok']],
            AuditLogger::redact(['token' => 'abc', 'nested' => ['client_secret' => 'x', 'name' => 'ok']]));
    }

    public function test_settings_changes_are_recorded_with_secrets_redacted(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->settings(SymposiumSettings::class, ['name' => 'Technova', 'venue' => 'Main Block']);
        $this->settings(PaymentSettings::class, ['razorpay_key_secret' => 'super-secret-value', 'online_payments_enabled' => true]);

        $symposium = Activity::query()->where('log_name', 'settings')->where('properties->group', 'symposium')->latest('id')->first();
        $this->assertSame('Technova', $symposium->properties['attributes']['name']);
        $this->assertArrayNotHasKey('edition', $symposium->properties['attributes']);

        $payments = Activity::query()->where('log_name', 'settings')->where('properties->group', 'payments')->latest('id')->first();
        $this->assertSame(AuditLogger::REDACTED, $payments->properties['attributes']['razorpay_key_secret']);
        $this->assertTrue($payments->properties['attributes']['online_payments_enabled']);
        $this->assertStringNotContainsString('super-secret-value', Activity::query()->get()->toJson());
    }

    public function test_sign_ins_and_failed_sign_ins_are_recorded_without_passwords(): void
    {
        $user = User::factory()->admin()->create(['email' => 'staff@example.com', 'password' => 'secret123']);

        $this->post('/login', ['email' => 'staff@example.com', 'password' => 'wrong-password-123']);
        $failed = Activity::query()->where('event', 'login_failed')->sole();
        $this->assertSame('staff@example.com', $failed->properties['email']);
        $this->assertStringNotContainsString('wrong-password-123', Activity::query()->get()->toJson());

        $this->post('/login', ['email' => 'staff@example.com', 'password' => 'secret123']);
        $login = Activity::query()->where('event', 'login')->sole();
        $this->assertTrue($login->causer->is($user));

        $this->post('/logout');
        $this->assertTrue(Activity::query()->where('event', 'logout')->exists());
    }

    public function test_role_and_permission_changes_are_recorded_as_net_changes(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        $role = Role::query()->where('name', 'coordinator')->firstOrFail();
        $before = $role->permissions->pluck('name')->all();
        Activity::query()->delete();
        $role->syncPermissions([...array_diff($before, ['feedback.view']), 'events.create']);

        $entry = Activity::query()->where('log_name', 'access')->where('subject_type', $role->getMorphClass())->sole();
        $this->assertSame(['events.create'], $entry->properties['added']);
        $this->assertSame(['feedback.view'], $entry->properties['removed']);

        $user = Coordinator::factory()->create()->user;
        Activity::query()->delete();
        $user->syncRoles(['admin']);

        $assigned = Activity::query()->where('log_name', 'access')->where('subject_id', $user->id)->sole();
        $this->assertSame(['admin'], $assigned->properties['added']);
        $this->assertSame(['coordinator'], $assigned->properties['removed']);

        // A plain removal is written when the request ends.
        Activity::query()->delete();
        $user->removeRole('admin');
        $this->assertSame(0, Activity::query()->count());
        app(RecordAccessChange::class)->flush();
        $this->assertSame(['admin'], Activity::query()->sole()->properties['removed']);
    }

    public function test_the_audit_log_is_read_only_and_needs_its_permission(): void
    {
        $event = Event::factory()->create(['name' => 'Robo Race']);

        $this->actingAs(Coordinator::factory()->create()->user->refresh());
        $this->get(ActivityLogResource::getUrl('index'))->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->get(ActivityLogResource::getUrl('index'))->assertOk()->assertSee('Audit log');

        $entry = Activity::query()->where('subject_type', $event->getMorphClass())->firstOrFail();

        Livewire::test(ListActivityLogs::class)
            ->assertCanSeeTableRecords([$entry])
            ->filterTable('log_name', 'model')
            ->assertCanSeeTableRecords([$entry])
            ->mountAction(TestAction::make('details')->table($entry))
            ->assertSee('Robo Race');

        $this->assertFalse(ActivityLogResource::canCreate());
        $this->assertFalse(ActivityLogResource::canEdit($entry));
        $this->assertFalse(ActivityLogResource::canDelete($entry));
        $this->assertFalse(ActivityLogResource::hasPage('edit'));
    }
}
