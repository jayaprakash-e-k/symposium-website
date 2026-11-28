<?php

namespace Tests\Feature\Admin;

use App\Enums\PaperStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Pages\Settings\ManagePayments;
use App\Filament\Pages\Settings\ManageRegistration;
use App\Filament\Resources\Coordinators\Pages\CreateCoordinator;
use App\Filament\Resources\EventRegistrations\Pages\ListEventRegistrations;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\PaperSubmissions\Pages\ListPaperSubmissions;
use App\Filament\Resources\Participants\Pages\ListParticipants;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Mail\CoordinatorInvitationMail;
use App\Mail\PaperResultMail;
use App\Mail\WinnerMail;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Settings\PaymentSettings;
use App\Settings\RegistrationSettings;
use App\Settings\SetupSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AdminActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);

        Mail::fake();
        Notification::fake();

        $this->admin = User::factory()->admin()->create()->refresh();
        $this->actingAs($this->admin);
    }

    private function assertMailed(string $mailable, int $times): void
    {
        $this->assertSame($times, Mail::sent($mailable)->count() + Mail::queued($mailable)->count(), "Expected {$times} {$mailable}");
    }

    public function test_inviting_a_coordinator_creates_the_account_and_sends_a_set_password_link(): void
    {
        $event = Event::factory()->create();

        Livewire::test(CreateCoordinator::class)
            ->fillForm([
                'name' => 'Priya R',
                'email' => 'Priya@Example.com',
                'phone' => '9876543210',
                'position' => 'student',
                'role' => 'coordinator',
                'events' => [$event->getKey()],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'priya@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('coordinator'));
        $this->assertFalse($user->canManageAllEvents());
        $this->assertTrue($user->coordinator->events->contains($event));
        $this->assertMailed(CoordinatorInvitationMail::class, 1);
        Mail::assertNothingSent(fn ($mail) => str_contains(serialize($mail), 'password'));
    }

    public function test_csv_import_creates_participants_skips_duplicates_and_reports_errors(): void
    {
        Participant::factory()->create(['user_id' => User::factory()->create(['email' => 'existing@example.com'])]);

        $csv = "name,email,phone,college,department,degree,year_of_study,college_roll_no\n"
            ."Asha K,asha@example.com,9876543210,Sunrise Institute,CSE,BE,III,22CS01\n"
            ."Old User,existing@example.com,9876543211,Sunrise Institute,CSE,BE,III,22CS02\n"
            ."Bad Row,not-an-email,123,Sunrise Institute,CSE,PHD,IX,\n";

        Livewire::test(ListParticipants::class)
            ->callAction('import', data: [
                'file' => UploadedFile::fake()->createWithContent('participants.csv', $csv),
                'send_invites' => true,
            ])
            ->assertHasNoActionErrors();

        $asha = User::query()->where('email', 'asha@example.com')->first();
        $this->assertNotNull($asha);
        $this->assertNotNull($asha->participant->code);
        $this->assertSame(3, User::query()->count()); // admin + existing + asha
        $this->assertNull(User::query()->where('email', 'not-an-email')->first());
        Notification::assertSentTo($asha, ResetPasswordNotification::class);
    }

    public function test_declaring_results_records_positions_and_emails_every_team_member(): void
    {
        $event = Event::factory()->team(1, 3)->create();
        $first = EventRegistration::factory()->for($event)->create();
        $first->members()->create(['event_id' => $event->getKey(), 'participant_id' => Participant::factory()->create()->getKey()]);
        $second = EventRegistration::factory()->for($event)->create();

        Livewire::test(ListEvents::class)
            ->callTableAction('declareResults', $event, data: [
                'position_1' => $first->getKey(),
                'position_2' => $second->getKey(),
                'position_3' => null,
                'notify' => true,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame([1 => $first->getKey(), 2 => $second->getKey()], $event->results()->pluck('event_registration_id', 'position')->all());
        $this->assertMailed(WinnerMail::class, 3);
        $this->assertSame(0, $event->results()->whereNull('notified_at')->count());
    }

    public function test_reviewing_a_paper_marks_reviewer_and_notifies_team(): void
    {
        $registration = EventRegistration::factory()->for(Event::factory()->papers())->create();
        $paper = PaperSubmission::query()->create(['event_registration_id' => $registration->getKey(), 'event_id' => $registration->event_id, 'title' => 'T', 'abstract' => 'A']);

        Livewire::test(ListPaperSubmissions::class)
            ->callTableAction('select', $paper, data: ['notify' => true])
            ->assertHasNoActionErrors();

        $paper->refresh();
        $this->assertSame(PaperStatus::Selected, $paper->status);
        $this->assertSame($this->admin->getKey(), $paper->reviewed_by);
        $this->assertMailed(PaperResultMail::class, 1);
    }

    public function test_event_coordinator_cannot_review_papers_of_other_events(): void
    {
        $coordinator = Coordinator::factory()->create();
        $mine = Event::factory()->papers()->create();
        $coordinator->events()->attach($mine);
        $otherRegistration = EventRegistration::factory()->for(Event::factory()->papers())->create();
        $paper = PaperSubmission::query()->create(['event_registration_id' => $otherRegistration->getKey(), 'event_id' => $otherRegistration->event_id, 'title' => 'T', 'abstract' => 'A']);

        $this->actingAs($coordinator->user->refresh());

        Livewire::test(ListPaperSubmissions::class)
            ->assertCanNotSeeTableRecords([$paper]);

        $this->assertSame(PaperStatus::Pending, $paper->refresh()->status);
    }

    public function test_staff_can_record_an_onspot_registration_fee(): void
    {
        $this->settings(RegistrationSettings::class, ['registration_fee' => 20000]);
        $participant = Participant::factory()->create();

        Livewire::test(ListParticipants::class)
            ->callTableAction('recordFee', $participant, data: ['method' => PaymentMethod::Onspot->value, 'amount' => 200, 'reference' => 'R-1'])
            ->assertHasNoActionErrors();

        $participant->refresh();
        $this->assertNotNull($participant->fee_paid_at);
        $this->assertSame(PaymentStatus::Paid, $participant->payments()->first()->status);
        $this->assertSame(20000, $participant->payments()->first()->amount);
    }

    public function test_staff_onspot_event_registration_uses_the_service(): void
    {
        $event = Event::factory()->team(1, 2)->closed()->create();
        $leader = Participant::factory()->create();
        $mate = Participant::factory()->create();

        Livewire::test(ListEventRegistrations::class)
            ->callAction('onSpot', data: [
                'event_id' => $event->getKey(),
                'leader_code' => strtolower($leader->code),
                'team_name' => 'Bits',
                'member_codes' => [$mate->code],
            ])
            ->assertHasNoActionErrors();

        $registration = $event->registrations()->firstOrFail();
        $this->assertSame(2, $registration->members()->count());
    }

    public function test_registration_fee_is_stored_in_paise(): void
    {
        Livewire::test(ManageRegistration::class)
            ->fillForm(['registration_fee' => 250.5, 'mode' => 'online', 'registration_enabled' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(25050, app(RegistrationSettings::class)->refresh()->registration_fee);
    }

    public function test_payment_secrets_are_never_sent_to_the_browser_and_blank_keeps_existing(): void
    {
        $this->settings(PaymentSettings::class, ['razorpay_key_id' => 'rzp_test_abc', 'razorpay_key_secret' => 'super-secret-value']);

        Livewire::test(ManagePayments::class)
            ->assertDontSee('super-secret-value')
            ->assertSet('data.razorpay_key_secret', null)
            ->fillForm(['online_payments_enabled' => true, 'razorpay_key_id' => 'rzp_test_abc', 'razorpay_key_secret' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(PaymentSettings::class)->refresh();
        $this->assertSame('super-secret-value', $settings->razorpay_key_secret);
        $this->assertTrue($settings->online_payments_enabled);
    }

    public function test_exports_download(): void
    {
        $registration = EventRegistration::factory()->for(Event::factory()->papers())->create();
        PaperSubmission::query()->create(['event_registration_id' => $registration->getKey(), 'event_id' => $registration->event_id, 'title' => '=HYPERLINK("x")', 'abstract' => 'A']);

        Livewire::test(ListParticipants::class)->callAction('exportSpreadsheet')->assertFileDownloaded('participants-'.now()->format('Y-m-d').'.xlsx');
        Livewire::test(ListParticipants::class)->callAction('exportSpreadsheet', data: ['format' => 'csv'])->assertFileDownloaded('participants-'.now()->format('Y-m-d').'.csv');
        Livewire::test(ListParticipants::class)->callAction('exportPdf')->assertFileDownloaded();
        Livewire::test(ListEventRegistrations::class)->callAction('exportSpreadsheet')->assertFileDownloaded();
        Livewire::test(ListPaperSubmissions::class)->callAction('exportSpreadsheet')->assertFileDownloaded();
        Livewire::test(ListPayments::class)->callAction('exportSpreadsheet')->assertFileDownloaded();
    }
}
