<?php

namespace Tests\Feature\Auth;

use App\Filament\Pages\Auth\EditProfile;
use App\Models\Coordinator;
use App\Models\Participant;
use App\Models\User;
use App\Settings\SetupSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const RECOVERY_CODES = ['aaaaaaaaaa-bbbbbbbbbb', 'cccccccccc-dddddddddd'];

    public function test_staff_can_enable_two_factor_from_the_profile_with_a_valid_code(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');

        $this->get('/admin/profile')->assertOk()->assertSee(__('filament-panels::auth/multi-factor/app/actions/set-up.label'));

        $action = TestAction::make('setUpAppAuthentication')->schemaComponent('app', schema: 'content');
        $page = Livewire::test(EditProfile::class)->mountAction($action);
        $secret = decrypt($page->instance()->mountedActions[0]['arguments']['encrypted'])['secret'];

        $page->setActionData(['password' => 'secret123', 'code' => '000000'])
            ->callMountedAction()
            ->assertHasActionErrors(['code']);
        $this->assertFalse($user->refresh()->hasTwoFactorEnabled());

        $page->setActionData(['password' => 'secret123', 'code' => (new Google2FA)->getCurrentOtp($secret)])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertSame($secret, $user->getAppAuthenticationSecret());
        $this->assertCount(8, $user->getAppAuthenticationRecoveryCodes());
    }

    public function test_secret_and_recovery_codes_are_encrypted_and_hashed_at_rest_and_the_remember_token_rotates(): void
    {
        $user = User::factory()->admin()->create(['remember_token' => 'old-remember-token']);
        $secret = $this->enableTwoFactor($user);

        $row = DB::table('users')->where('id', $user->id)->first();
        $this->assertStringNotContainsString($secret, (string) $row->app_authentication_secret);
        $this->assertSame($secret, decrypt($row->app_authentication_secret, unserialize: false));

        $stored = $user->refresh()->getAppAuthenticationRecoveryCodes();
        $this->assertStringNotContainsString(self::RECOVERY_CODES[0], (string) $row->app_authentication_recovery_codes);
        $this->assertTrue(Hash::check(self::RECOVERY_CODES[0], $stored[0]));

        $this->assertNotSame('old-remember-token', $user->getRememberToken());
        $this->assertArrayNotHasKey('app_authentication_secret', $user->toArray());
    }

    public function test_password_alone_does_not_sign_in_an_account_with_two_factor(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $this->enableTwoFactor($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        // Nothing in the panel (pages or Livewire) is reachable before the code is entered.
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/profile')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get(route('two-factor.login'))->assertOk()->assertSee(__('Authentication code'));
    }

    public function test_a_valid_code_completes_the_sign_in(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $secret = $this->enableTwoFactor($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123', 'remember' => '1']);

        $this->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk();

        // The challenge is single-use.
        $this->post('/logout');
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_a_used_code_cannot_be_replayed(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $secret = $this->enableTwoFactor($user);
        $code = (new Google2FA)->getCurrentOtp($secret);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->post(route('two-factor.login.store'), ['code' => $code])->assertRedirect('/admin');
        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->from(route('two-factor.login'))->post(route('two-factor.login.store'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_wrong_codes_are_rejected_and_rate_limited(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $secret = $this->enableTwoFactor($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('two-factor.login'))->post(route('two-factor.login.store'), ['code' => '000000'])
                ->assertRedirect(route('two-factor.login'))
                ->assertSessionHasErrors('code');
        }

        $this->from(route('two-factor.login'))->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertSessionHasErrors('code');
        $this->assertStringStartsWith('Too many attempts.', session('errors')->first('code'));
        $this->assertGuest();
    }

    public function test_a_recovery_code_works_exactly_once(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $this->enableTwoFactor($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->post(route('two-factor.login.store'), ['recovery_code' => self::RECOVERY_CODES[0]])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->assertCount(1, $user->refresh()->getAppAuthenticationRecoveryCodes());
        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->from(route('two-factor.login'))->post(route('two-factor.login.store'), ['recovery_code' => self::RECOVERY_CODES[0]])
            ->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_the_challenge_expires_and_needs_a_password_step_first(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $secret = $this->enableTwoFactor($user);

        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
        $this->post(route('two-factor.login.store'), ['code' => '123456'])->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->travel(6)->minutes();

        $this->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_wrong_password_never_reaches_the_challenge(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $this->enableTwoFactor($user);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_roles_that_require_two_factor_are_sent_to_set_it_up(): void
    {
        config(['symposium.require_two_factor_roles' => ['admin']]);
        $setUpUrl = route('filament.admin.auth.multi-factor-authentication.set-up-required');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin')->assertRedirect($setUpUrl);
        $this->get('/admin/events')->assertRedirect($setUpUrl);
        $this->get($setUpUrl)->assertOk();

        $this->enableTwoFactor($admin);
        $this->actingAs($admin->refresh())->get('/admin')->assertOk();

        // Roles not in the list keep 2FA optional.
        $this->actingAs(Coordinator::factory()->create()->user->refresh())->get('/admin')->assertOk();
    }

    public function test_the_setup_wizard_runs_before_the_two_factor_requirement(): void
    {
        config(['symposium.require_two_factor_roles' => ['super-admin']]);
        $this->settings(SetupSettings::class, ['completed_at' => null]);

        $user = User::factory()->superAdmin()->create();
        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/setup');
        $this->get('/admin/setup')->assertOk();
    }

    public function test_disabling_two_factor_requires_the_current_password_and_a_valid_code(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $secret = $this->enableTwoFactor($user);
        $this->actingAs($user->refresh());
        Filament::setCurrentPanel('admin');

        $action = TestAction::make('disableAppAuthentication')->schemaComponent('app', schema: 'content');

        Livewire::test(EditProfile::class)
            ->callAction($action, ['password' => 'wrong-password', 'code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertHasActionErrors(['password']);
        $this->assertTrue($user->refresh()->hasTwoFactorEnabled());

        Livewire::test(EditProfile::class)
            ->callAction($action, ['password' => 'secret123', 'code' => '000000'])
            ->assertHasActionErrors(['code']);
        $this->assertTrue($user->refresh()->hasTwoFactorEnabled());

        Livewire::test(EditProfile::class)
            ->callAction($action, ['password' => 'secret123', 'code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertHasNoActionErrors();
        $this->assertFalse($user->refresh()->hasTwoFactorEnabled());
    }

    public function test_participants_are_unaffected(): void
    {
        config(['symposium.require_two_factor_roles' => ['super-admin', 'admin', 'coordinator', 'participant']]);

        $user = Participant::factory()->create()->user;
        $user->forceFill(['password' => 'secret123'])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->refresh()->mustUseTwoFactor());
        $this->get('/admin/profile')->assertForbidden();
    }

    /**
     * Turn on 2FA the way the set-up action stores it; returns the TOTP secret.
     */
    private function enableTwoFactor(User $user): string
    {
        $provider = AppAuthentication::make();
        $secret = (new Google2FA)->generateSecretKey(16);

        $provider->saveSecret($user, $secret);
        $provider->saveRecoveryCodes($user, self::RECOVERY_CODES);

        return $secret;
    }
}
