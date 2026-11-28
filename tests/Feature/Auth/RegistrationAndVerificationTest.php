<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailVerificationCodeMail;
use App\Models\Participant;
use App\Models\User;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Asha Kumar',
            'email' => 'Asha@Example.com',
            'phone' => '9876543210',
            'college' => 'Sunrise Institute of Technology',
            'department' => 'CSE',
            'degree' => 'BE',
            'year_of_study' => 'III',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => '1',
            ...$overrides,
        ];
    }

    private function openRegistration(): void
    {
        $this->settings(RegistrationSettings::class, ['registration_enabled' => true, 'mode' => 'online']);
    }

    public function test_participant_can_register_and_receives_a_verification_code(): void
    {
        Mail::fake();
        $this->openRegistration();

        $this->post('/register', $this->payload())->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'asha@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->isParticipant());
        $this->assertMatchesRegularExpression('/^SYM\d{4}$/', $user->participant->code);
        Mail::assertQueued(EmailVerificationCodeMail::class, fn ($mail) => $mail->hasTo('asha@example.com'));
    }

    public function test_registration_is_rejected_when_closed_or_outside_the_window(): void
    {
        $this->post('/register', $this->payload())->assertSessionHasErrors('email');

        $this->openRegistration();
        $this->settings(ScheduleSettings::class, ['registration_closes_at' => CarbonImmutable::now()->subDay()]);
        $this->post('/register', $this->payload())->assertSessionHasErrors('email');

        $this->assertDatabaseCount('participants', 0);
    }

    public function test_honeypot_and_invalid_input_are_rejected(): void
    {
        $this->openRegistration();

        config(['honeypot.enabled' => true]);
        $this->post('/register', $this->payload(['my_name' => 'http://spam.test', 'valid_from' => 'x']))->assertSessionHasErrors('email');
        config(['honeypot.enabled' => false]);
        $this->post('/register', $this->payload(['phone' => '12345', 'degree' => '-1']))->assertSessionHasErrors(['phone', 'degree']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_email_used_by_staff_cannot_be_registered_again(): void
    {
        $this->openRegistration();
        User::factory()->admin()->create(['email' => 'asha@example.com']);

        $this->post('/register', $this->payload())->assertSessionHasErrors('email');
    }

    public function test_unverified_participant_cannot_reach_the_participant_area(): void
    {
        $participant = Participant::factory()->create();
        $participant->user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($participant->user)->get('/dashboard')->assertRedirect(route('verification.notice'));
        $this->actingAs($participant->user)->get('/my-events')->assertRedirect(route('verification.notice'));
    }

    public function test_correct_code_verifies_and_wrong_codes_lock_after_five_attempts(): void
    {
        Mail::fake();
        $participant = Participant::factory()->create();
        $user = $participant->user;
        $user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($user)->post('/verify-email/resend')->assertSessionHasNoErrors();
        $code = null;
        Mail::assertQueued(EmailVerificationCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->post('/verify-email', ['code' => $wrong])->assertSessionHasErrors('code');
        }

        // Even the right code no longer works once locked.
        $this->actingAs($user)->post('/verify-email', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_valid_code_marks_the_email_verified(): void
    {
        Mail::fake();
        $participant = Participant::factory()->create();
        $user = $participant->user;
        $user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($user)->post('/verify-email/resend');
        $code = null;
        Mail::assertQueued(EmailVerificationCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $this->actingAs($user)->post('/verify-email', ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseCount('one_time_codes', 0);
    }

    public function test_empty_or_non_numeric_codes_are_rejected(): void
    {
        $participant = Participant::factory()->create();
        $participant->user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($participant->user)->post('/verify-email', ['code' => ''])->assertSessionHasErrors('code');
        $this->actingAs($participant->user)->post('/verify-email', ['code' => 'abcdef'])->assertSessionHasErrors('code');
    }

    public function test_inactive_users_cannot_log_in_and_staff_are_sent_to_the_admin_panel(): void
    {
        $inactive = User::factory()->inactive()->create(['password' => 'secret123']);
        $this->post('/login', ['email' => $inactive->email, 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $admin = User::factory()->admin()->create(['password' => 'secret123']);
        $this->post('/login', ['email' => $admin->email, 'password' => 'secret123'])->assertRedirect('/admin');
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertStatus(429);
    }
}
