<?php

namespace Tests\Feature\Settings;

use App\Filament\Pages\Settings\ManageSecurity;
use App\Models\Coordinator;
use App\Models\User;
use App\Settings\SecuritySettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SecuritySettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // phpunit.xml sets REQUIRE_TWO_FACTOR_ROLES="" (override off); these tests exercise the setting.
        config(['symposium.require_two_factor_roles' => null]);
        Filament::setCurrentPanel('admin');
    }

    public function test_the_setting_decides_which_roles_must_use_two_factor(): void
    {
        $setUpUrl = route('filament.admin.auth.multi-factor-authentication.set-up-required');
        $this->settings(SecuritySettings::class, ['two_factor_required_roles' => ['coordinator']]);

        $coordinator = Coordinator::factory()->create()->user->refresh();
        $this->actingAs($coordinator)->get('/admin')->assertRedirect($setUpUrl);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin')->assertOk();

        $this->settings(SecuritySettings::class, ['two_factor_required_roles' => []]);
        $this->actingAs($coordinator)->get('/admin')->assertOk();
    }

    public function test_the_environment_variable_overrides_the_setting(): void
    {
        $this->settings(SecuritySettings::class, ['two_factor_required_roles' => ['admin']]);
        $admin = User::factory()->admin()->create();

        config(['symposium.require_two_factor_roles' => []]);
        $this->assertSame([], SecuritySettings::twoFactorRequiredRoles());
        $this->assertTrue(SecuritySettings::isOverriddenByEnvironment());
        $this->assertFalse($admin->mustUseTwoFactor());

        config(['symposium.require_two_factor_roles' => null]);
        $this->assertSame(['admin'], SecuritySettings::twoFactorRequiredRoles());
        $this->assertTrue($admin->refresh()->mustUseTwoFactor());
    }

    public function test_admins_with_the_permission_can_update_security_settings(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ManageSecurity::class)
            ->fillForm(['two_factor_required_roles' => ['super-admin', 'coordinator', 'participant'], 'activity_log_retention_days' => 90])
            ->call('save')
            ->assertHasFormErrors(['two_factor_required_roles.2']);

        Livewire::test(ManageSecurity::class)
            ->fillForm(['two_factor_required_roles' => ['super-admin', 'coordinator'], 'activity_log_retention_days' => 5])
            ->call('save')
            ->assertHasFormErrors(['activity_log_retention_days']);

        Livewire::test(ManageSecurity::class)
            ->fillForm(['two_factor_required_roles' => ['super-admin', 'coordinator'], 'activity_log_retention_days' => 90])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(SecuritySettings::class)->refresh();
        $this->assertSame(['super-admin', 'coordinator'], $settings->two_factor_required_roles);
        $this->assertSame(90, $settings->activity_log_retention_days);
    }

    public function test_the_page_requires_its_permission(): void
    {
        $this->actingAs(Coordinator::factory()->create()->user->refresh());

        $this->assertFalse(ManageSecurity::canAccess());
        $this->get('/admin/settings/security')->assertForbidden();
    }
}
