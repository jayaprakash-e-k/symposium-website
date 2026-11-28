<?php

namespace Tests\Feature\Auth;

use App\Filament\Pages\Auth\EditProfile;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Mail\TwoFactorCodeMail;
use App\Models\OneTimeCode;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorEmailCodeTest extends TestCase
{
    use RefreshDatabase;

    private function emailOnlyUser(): User
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);
        $user->forceFill(['has_email_authentication' => true])->save();

        return $user;
    }

    private function lastCode(): string
    {
        $code = null;
        Mail::assertQueued(TwoFactorCodeMail::class, function (TwoFactorCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        return (string) $code;
    }

    public function test_email_only_accounts_get_a_code_by_email_and_can_sign_in_with_it(): void
    {
        Mail::fake();
        $user = $this->emailOnlyUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $this->get(route('two-factor.login'))->assertOk()->assertSee(__('Code from your e-mail'))->assertDontSee(__('Authentication code'));
        Mail::assertQueued(TwoFactorCodeMail::class, fn (TwoFactorCodeMail $mail): bool => $mail->hasTo($user->email));
        $code = $this->lastCode();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        // Stored as an HMAC, never in plain text.
        $this->assertNotSame($code, OneTimeCode::query()->where('user_id', $user->id)->value('code_hash'));

        // Opening the page again does not send another code.
        $this->get(route('two-factor.login'))->assertOk();
        Mail::assertQueuedCount(1);

        $wrong = $code === '111111' ? '222222' : '111111';
        $this->post(route('two-factor.login.store'), ['email_code' => $wrong])->assertSessionHasErrors('email_code');
        $this->assertGuest();

        $this->post(route('two-factor.login.store'), ['email_code' => $code])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_expired_email_code_is_rejected(): void
    {
        Mail::fake();
        $user = $this->emailOnlyUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->get(route('two-factor.login'));
        $code = $this->lastCode();

        OneTimeCode::query()->where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);

        $this->post(route('two-factor.login.store'), ['email_code' => $code])
            ->assertSessionHasErrors(['email_code' => __('That code has expired. Ask for a new one.')]);
        $this->assertGuest();
    }

    public function test_an_authenticator_code_is_not_accepted_for_an_email_only_account(): void
    {
        Mail::fake();
        $user = $this->emailOnlyUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->post(route('two-factor.login.store'), ['code' => '123456'])->assertSessionHasErrors('email_code');
        $this->assertGuest();
    }

    public function test_users_with_both_methods_can_choose_and_resending_is_throttled(): void
    {
        Mail::fake();
        $user = $this->emailOnlyUser();
        $secret = (new Google2FA)->generateSecretKey(16);
        AppAuthentication::make()->saveSecret($user, $secret);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        // The authenticator app is the default; no e-mail is sent until asked for.
        $this->get(route('two-factor.login'))->assertOk()->assertSee(__('Authentication code'))->assertSee(__('E-mail me a code instead'));
        Mail::assertNothingQueued();

        $this->post(route('two-factor.login.email'))->assertRedirect(route('two-factor.login'));
        $this->get(route('two-factor.login'))->assertSee(__('Code from your e-mail'))->assertSee(__('Use the authenticator app instead'));
        Mail::assertQueuedCount(1);

        $this->post(route('two-factor.login.email'))->assertSessionHasErrors('email_code');
        Mail::assertQueuedCount(1);

        // Either method completes the sign-in.
        $this->get(route('two-factor.login').'?method=app')->assertSee(__('Authentication code'));
        $this->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_can_turn_on_email_codes_from_the_profile(): void
    {
        Notification::fake();
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');

        $action = TestAction::make('setUpEmailAuthentication')->schemaComponent('email_code', schema: 'content');
        $page = Livewire::test(EditProfile::class)->mountAction($action);

        $code = null;
        Notification::assertSentTo($user, TwoFactorCodeNotification::class, function (TwoFactorCodeNotification $notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });

        $page->setActionData(['code' => $code])->callMountedAction()->assertHasNoActionErrors();

        $this->assertTrue($user->refresh()->hasEmailAuthentication());
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertFalse($user->hasAppTwoFactor());
    }

    public function test_the_email_code_mail_renders_with_the_code(): void
    {
        $user = User::factory()->create(['name' => 'Asha']);
        $html = (new TwoFactorCodeMail($user, '424242'))->render();

        $this->assertStringContainsString('424242', $html);
        $this->assertSame(TwoFactorChallengeController::EMAIL_CODE_PURPOSE, 'two_factor_login');
    }
}
