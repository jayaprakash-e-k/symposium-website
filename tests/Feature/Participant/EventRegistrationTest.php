<?php

namespace Tests\Feature\Participant;

use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Settings\RegistrationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->settings(RegistrationSettings::class, ['registration_enabled' => true, 'mode' => 'online']);
    }

    public function test_participant_registers_for_an_individual_event(): void
    {
        $participant = Participant::factory()->create();
        $event = Event::factory()->create();

        $this->actingAs($participant->user)->post(route('events.register', $event))->assertRedirect();

        $this->assertDatabaseHas('registration_members', ['event_id' => $event->id, 'participant_id' => $participant->id]);
    }

    public function test_team_registration_validates_members_and_size(): void
    {
        $leader = Participant::factory()->create();
        [$a, $b, $c] = Participant::factory()->count(3)->create();
        $event = Event::factory()->team(2, 3)->create();

        // Too small.
        $this->actingAs($leader->user)->post(route('events.register', $event))->assertSessionHasErrors('general');
        // Too large.
        $this->actingAs($leader->user)->post(route('events.register', $event), ['members' => [$a->code, $b->code, $c->code]])->assertSessionHasErrors('general');
        // Unknown member.
        $this->actingAs($leader->user)->post(route('events.register', $event), ['members' => ['NOPE9999']])->assertSessionHasErrors('general');

        $this->actingAs($leader->user)->post(route('events.register', $event), ['team_name' => 'Alpha', 'members' => [$a->code, $b->code]])->assertRedirect();

        $this->assertSame(3, EventRegistration::query()->firstOrFail()->members()->count());
    }

    public function test_a_participant_cannot_be_in_two_teams_for_the_same_event(): void
    {
        $event = Event::factory()->team(2, 2)->create();
        [$leader1, $leader2, $shared] = Participant::factory()->count(3)->create();

        $this->actingAs($leader1->user)->post(route('events.register', $event), ['members' => [$shared->code]])->assertRedirect();
        $this->actingAs($leader2->user)->post(route('events.register', $event), ['members' => [$shared->code]])->assertSessionHasErrors('general');

        $this->assertSame(1, EventRegistration::query()->count());
    }

    public function test_closed_started_and_full_events_reject_registrations(): void
    {
        $participant = Participant::factory()->create();

        foreach ([Event::factory()->closed()->create(), Event::factory()->started()->create(), Event::factory()->create(['capacity' => 0])] as $event) {
            $this->actingAs($participant->user)->post(route('events.register', $event))->assertSessionHasErrors('general');
        }

        $this->assertDatabaseCount('event_registrations', 0);
    }

    public function test_online_registration_disabled_blocks_self_registration(): void
    {
        $this->settings(RegistrationSettings::class, ['registration_enabled' => false]);
        $participant = Participant::factory()->create();

        $this->actingAs($participant->user)->post(route('events.register', Event::factory()->create()))->assertSessionHasErrors('general');
    }

    public function test_participants_cannot_view_or_cancel_someone_elses_registration(): void
    {
        $registration = EventRegistration::factory()->create();
        $intruder = Participant::factory()->create();

        $this->actingAs($intruder->user)->get(route('registrations.show', $registration))->assertForbidden();
        $this->actingAs($intruder->user)->delete(route('registrations.destroy', $registration))->assertForbidden();
        $this->actingAs($intruder->user)->post(route('registrations.members.store', $registration), ['code' => $intruder->code])->assertForbidden();

        $this->assertModelExists($registration);
    }

    public function test_only_the_leader_can_cancel_and_not_after_the_event_starts(): void
    {
        $event = Event::factory()->team(1, 2)->create();
        [$leader, $member] = Participant::factory()->count(2)->create();
        $this->actingAs($leader->user)->post(route('events.register', $event), ['members' => [$member->code]]);
        $registration = EventRegistration::query()->firstOrFail();

        $this->actingAs($member->user)->get(route('registrations.show', $registration))->assertOk();
        $this->actingAs($member->user)->delete(route('registrations.destroy', $registration))->assertForbidden();

        $event->update(['starts_at' => now()->subMinute()]);
        $this->actingAs($leader->user)->delete(route('registrations.destroy', $registration))->assertSessionHasErrors('general');

        $event->update(['starts_at' => now()->addDay()]);
        $this->actingAs($leader->user)->delete(route('registrations.destroy', $registration))->assertRedirect(route('registrations.index'));
        $this->assertModelMissing($registration);
    }

    public function test_required_registration_fee_blocks_event_registration_until_paid(): void
    {
        $this->settings(RegistrationSettings::class, ['registration_fee' => 20000, 'require_fee_before_event_registration' => true]);
        $event = Event::factory()->create();
        $unpaid = Participant::factory()->create();
        $paid = Participant::factory()->feePaid()->create();

        $this->actingAs($unpaid->user)->post(route('events.register', $event))->assertSessionHasErrors('general');
        $this->actingAs($paid->user)->post(route('events.register', $event))->assertRedirect();
    }

    public function test_guests_and_staff_cannot_use_the_participant_area(): void
    {
        $event = Event::factory()->create();

        $this->post(route('events.register', $event))->assertRedirect(route('login'));

        $coordinator = Coordinator::factory()->create();
        $this->actingAs($coordinator->user)->get('/dashboard')->assertRedirect('/admin');
    }
}
