<?php

namespace Tests\Feature\CheckIn;

use App\Enums\Attendance;
use App\Enums\PaymentStatus;
use App\Filament\Pages\CheckIn;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\User;
use App\Services\PdfService;
use App\Settings\RegistrationSettings;
use App\Settings\SetupSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);

        Mail::fake();
    }

    public function test_pass_pdf_embeds_a_qr_with_a_valid_signed_check_in_link(): void
    {
        $participant = Participant::factory()->create();
        $pdf = app(PdfService::class);

        $url = $pdf->checkInUrl($participant);
        $this->assertStringContainsString('/check-in/'.$participant->code, $url);
        $this->assertTrue(Request::create($url)->hasValidSignature());

        $output = $pdf->participantPass($participant)->output();
        $this->assertStringStartsWith('%PDF', $output);
        $this->assertStringContainsString('/Subtype /Image', $output);
    }

    public function test_signed_link_opens_the_check_in_page_for_staff_only(): void
    {
        $participant = Participant::factory()->create();
        $url = app(PdfService::class)->checkInUrl($participant);

        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs(Participant::factory()->create()->user)->get($url)->assertForbidden();

        $this->actingAs(Coordinator::factory()->create()->user)
            ->get($url)
            ->assertRedirect(CheckIn::getUrl(['code' => $participant->code]));

        $this->actingAs(User::factory()->admin()->create());
        $this->get($url.'tampered')->assertForbidden();
        $this->travel(config('symposium.checkin_link_days') + 1)->days();
        $this->get($url)->assertForbidden();
    }

    public function test_check_in_page_access(): void
    {
        $this->actingAs(Coordinator::factory()->create()->user)->get(CheckIn::getUrl())->assertOk()->assertSee('Scan a pass');
        Auth::logout();
        $this->actingAs(Participant::factory()->create()->user)->get(CheckIn::getUrl())->assertForbidden();
    }

    public function test_lookup_accepts_a_scanned_signed_url_and_check_in_is_idempotent(): void
    {
        $participant = Participant::factory()->create();
        $first = User::factory()->admin()->create(['name' => 'Desk One']);
        $second = User::factory()->admin()->create(['name' => 'Desk Two']);

        $this->actingAs($first);
        Livewire::test(CheckIn::class)
            ->call('lookup', app(PdfService::class)->checkInUrl($participant))
            ->assertSet('code', $participant->code)
            ->assertSee($participant->user->name)
            ->call('checkIn');

        $participant->refresh();
        $this->assertNotNull($participant->checked_in_at);
        $this->assertSame($first->id, $participant->checked_in_by);
        $checkedAt = $participant->checked_in_at;

        $this->travel(5)->minutes();
        $this->actingAs($second);
        Livewire::withQueryParams(['code' => $participant->code])->test(CheckIn::class)
            ->assertSee('Checked in')
            ->call('checkIn');

        $participant->refresh();
        $this->assertSame($first->id, $participant->checked_in_by, 'second scan must not overwrite');
        $this->assertTrue($checkedAt->equalTo($participant->checked_in_at));
    }

    public function test_attendance_is_limited_to_events_the_coordinator_manages(): void
    {
        $coordinator = Coordinator::factory()->create();
        $mine = Event::factory()->create(['name' => 'Robo Race']);
        $other = Event::factory()->create(['name' => 'Secret Hackathon']);
        $coordinator->events()->attach($mine);

        $participant = Participant::factory()->create();
        $myReg = EventRegistration::factory()->for($mine)->create(['leader_id' => $participant->id]);
        $otherReg = EventRegistration::factory()->for($other)->create(['leader_id' => $participant->id]);
        $myMember = $myReg->members()->first();
        $otherMember = $otherReg->members()->first();

        $this->actingAs($coordinator->user);

        Livewire::withQueryParams(['code' => $participant->code])->test(CheckIn::class)
            ->assertSee('Robo Race')
            ->assertDontSee('Secret Hackathon')
            ->call('setAttendance', $myMember->id, 'absent')
            ->call('setAttendance', $otherMember->id, 'present')->assertForbidden();

        $this->assertSame(Attendance::Absent, $myMember->fresh()->attendance);
        $this->assertNull($otherMember->fresh()->attendance);
    }

    public function test_staff_register_walk_ins_for_managed_events_only(): void
    {
        $coordinator = Coordinator::factory()->create();
        $mine = Event::factory()->closed()->create();
        $other = Event::factory()->create();
        $coordinator->events()->attach($mine);
        $participant = Participant::factory()->create();

        $this->actingAs($coordinator->user);

        Livewire::withQueryParams(['code' => $participant->code])->test(CheckIn::class)
            ->set('eventToRegister', $mine->id)
            ->call('registerForEvent')
            ->assertHasNoErrors()
            ->set('eventToRegister', $other->id)
            ->call('registerForEvent')->assertForbidden();

        $this->assertDatabaseHas('registration_members', ['event_id' => $mine->id, 'participant_id' => $participant->id]);
        $this->assertDatabaseMissing('registration_members', ['event_id' => $other->id, 'participant_id' => $participant->id]);
    }

    public function test_fee_can_be_collected_at_check_in(): void
    {
        $this->settings(RegistrationSettings::class, ['registration_fee' => 20000]);
        $participant = Participant::factory()->create();

        $this->actingAs(Coordinator::factory()->create()->user);

        Livewire::withQueryParams(['code' => $participant->code])->test(CheckIn::class)
            ->assertSee('Fee due')
            ->call('recordFee')
            ->assertSee('Fee paid');

        $this->assertNotNull($participant->fresh()->fee_paid_at);
        $this->assertSame(PaymentStatus::Paid, $participant->payments()->first()->status);
        $this->assertSame(20000, $participant->payments()->first()->amount);
    }

    public function test_unknown_code_shows_nothing(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CheckIn::class)
            ->set('manualCode', ' nope 99 ')
            ->call('lookup')
            ->assertSet('code', 'NOPE99')
            ->assertSee('Ready to check in');
    }
}
