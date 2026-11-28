<?php

namespace Tests\Feature\Admin;

use App\Enums\Attendance;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Filament\Resources\EventRegistrations\EventRegistrationResource;
use App\Filament\Resources\EventRegistrations\Pages\ViewEventRegistration;
use App\Filament\Resources\EventRegistrations\RelationManagers\MembersRelationManager;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\PaperSubmission;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationViewTest extends TestCase
{
    use RefreshDatabase;

    private function registration(): EventRegistration
    {
        $event = Event::factory()->papers()->create(['name' => 'Circuit Sprint', 'fee' => 10000]);
        $registration = EventRegistration::factory()->for($event)->create(['team_name' => 'Volt Squad']);

        $payment = new Payment(['participant_id' => $registration->leader_id, 'purpose' => PaymentPurpose::EventFee, 'amount' => 10000, 'currency' => 'INR', 'method' => PaymentMethod::Onspot]);
        $payment->payable()->associate($registration);
        $payment->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => now()])->save();

        EventResult::query()->create(['event_id' => $event->id, 'position' => 2, 'event_registration_id' => $registration->id]);

        return $registration;
    }

    public function test_admin_sees_the_full_registration(): void
    {
        $registration = $this->registration();
        Storage::fake('local');
        Storage::disk('local')->put('papers/x.pdf', '%PDF-1.4 test');
        PaperSubmission::query()->create(['event_registration_id' => $registration->id, 'event_id' => $registration->event_id, 'title' => 'Edge Inference', 'abstract' => 'x', 'status' => 'pending'])
            ->forceFill(['file_path' => 'papers/x.pdf', 'original_name' => 'paper.pdf'])->save();

        $this->actingAs(User::factory()->admin()->create()->refresh());

        $this->get(EventRegistrationResource::getUrl('view', ['record' => $registration]))
            ->assertOk()
            ->assertSee('Circuit Sprint')
            ->assertSee('Volt Squad')
            ->assertSee($registration->leader->code)
            ->assertSee('Edge Inference')
            ->assertSee('Second place')
            ->assertSee(Money::format(10000));

        Livewire::test(ViewEventRegistration::class, ['record' => $registration->getRouteKey()])
            ->callAction([['name' => 'downloadPaper', 'context' => ['schemaComponent' => 'infolist.paper-submission::section']]])
            ->assertFileDownloaded();
    }

    public function test_global_search_opens_the_view_page(): void
    {
        $registration = $this->registration();

        $this->assertSame(
            EventRegistrationResource::getUrl('view', ['record' => $registration]),
            EventRegistrationResource::getGlobalSearchResultUrl($registration),
        );
    }

    public function test_staff_mark_member_attendance(): void
    {
        $registration = $this->registration();
        $member = $registration->members()->firstOrFail();

        $this->actingAs(User::factory()->admin()->create()->refresh());

        Livewire::test(MembersRelationManager::class, ['ownerRecord' => $registration, 'pageClass' => ViewEventRegistration::class])
            ->assertCanSeeTableRecords([$member])
            ->call('updateTableColumnState', 'attendance', (string) $member->getKey(), Attendance::Present->value);

        $this->assertSame(Attendance::Present, $member->fresh()->attendance);
    }

    public function test_coordinators_only_open_registrations_for_their_events(): void
    {
        $registration = $this->registration();
        $coordinator = Coordinator::factory()->create();
        $mine = EventRegistration::factory()->create();
        $coordinator->events()->attach($mine->event_id);

        $this->actingAs($coordinator->user->refresh());

        $this->get(EventRegistrationResource::getUrl('view', ['record' => $mine]))->assertOk();
        $this->get(EventRegistrationResource::getUrl('view', ['record' => $registration]))->assertNotFound();
    }
}
