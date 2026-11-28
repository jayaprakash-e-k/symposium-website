<?php

namespace Tests\Feature\Public;

use App\Enums\ParticipantSource;
use App\Enums\RegistrationStatus;
use App\Mail\EmailVerificationCodeMail;
use App\Models\Event;
use App\Models\User;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OnspotRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Walk In', 'email' => 'walkin@example.com', 'phone' => '9876543210',
            'college' => 'Sunrise Institute', 'department' => 'CSE', 'degree' => 'BE', 'year_of_study' => 'II',
            'password' => 'secret123', 'password_confirmation' => 'secret123', ...$overrides,
        ];
    }

    public function test_walk_in_registers_and_is_auto_registered_for_the_scanned_event_after_verification(): void
    {
        Mail::fake();
        // Online registration is closed; on-spot still works.
        $this->settings(RegistrationSettings::class, ['registration_enabled' => false, 'onspot_self_registration' => true]);
        $this->settings(ScheduleSettings::class, ['registration_closes_at' => CarbonImmutable::now()->subDay()]);
        $event = Event::factory()->paid(10000)->create(['name' => 'Code Debugging']);

        $this->get(route('onspot.create', ['event' => $event->slug]))->assertOk()->assertSee('Code Debugging');
        $this->post(route('onspot.store'), $this->payload(['event' => $event->slug]))->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'walkin@example.com')->firstOrFail();
        $this->assertSame(ParticipantSource::Onspot, $user->participant->source);

        $code = null;
        Mail::assertQueued(EmailVerificationCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $response = $this->post(route('verification.verify'), ['code' => $code]);

        $registration = $user->participant->ledRegistrations()->firstOrFail();
        $response->assertRedirect(route('registrations.show', $registration));
        $this->assertSame($event->id, $registration->event_id);
        $this->assertSame(RegistrationStatus::Confirmed, $registration->status, 'on-spot fees are collected at the desk');
    }

    public function test_on_spot_can_be_switched_off(): void
    {
        $this->settings(RegistrationSettings::class, ['onspot_self_registration' => false]);

        $this->get(route('onspot.create'))->assertOk()->assertSee('On-spot self-registration is closed.');
        $this->post(route('onspot.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('participants', 0);
    }

    public function test_validation_honeypot_and_duplicate_email(): void
    {
        $this->settings(RegistrationSettings::class, ['onspot_self_registration' => true]);
        User::factory()->create(['email' => 'walkin@example.com']);

        $this->post(route('onspot.store'), $this->payload())->assertSessionHasErrors('email');
        config(['honeypot.enabled' => true]);
        $this->post(route('onspot.store'), $this->payload(['email' => 'new@example.com', 'my_name' => 'x', 'valid_from' => 'x']))->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
        config(['honeypot.enabled' => false]);
        $this->post(route('onspot.store'), $this->payload(['email' => 'new2@example.com', 'phone' => '123']))->assertSessionHasErrors('phone');
    }

    public function test_unpublished_or_unknown_event_slugs_are_ignored(): void
    {
        $this->settings(RegistrationSettings::class, ['onspot_self_registration' => true]);
        Event::factory()->create(['is_published' => false, 'slug' => 'hidden']);

        $this->get(route('onspot.create', ['event' => 'hidden']))->assertOk()->assertDontSee('You will be registered for');
    }
}
