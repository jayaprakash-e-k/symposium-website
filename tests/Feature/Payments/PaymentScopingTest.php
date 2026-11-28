<?php

namespace Tests\Feature\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exports\PaymentsExport;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Coordinator;
use App\Models\Department;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use App\Services\Reports\FinancialReport;
use App\Services\Reports\ReportScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentScopingTest extends TestCase
{
    use RefreshDatabase;

    private Event $mine;

    private Event $other;

    private Payment $myEventFee;

    private Payment $otherEventFee;

    private Payment $myParticipantRegistrationFee;

    private Payment $otherParticipantRegistrationFee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mine = Event::factory()->create(['fee' => 30000]);
        $this->other = Event::factory()->create(['fee' => 50000]);

        $myRegistration = EventRegistration::factory()->for($this->mine)->create();
        $otherRegistration = EventRegistration::factory()->for($this->other)->create();

        $this->myEventFee = $this->payment($myRegistration, $myRegistration->leader, PaymentPurpose::EventFee, 30000);
        $this->otherEventFee = $this->payment($otherRegistration, $otherRegistration->leader, PaymentPurpose::EventFee, 50000);
        $this->myParticipantRegistrationFee = $this->payment($myRegistration->leader, $myRegistration->leader, PaymentPurpose::RegistrationFee, 20000);
        $this->otherParticipantRegistrationFee = $this->payment($otherRegistration->leader, $otherRegistration->leader, PaymentPurpose::RegistrationFee, 20000);
    }

    private function payment(Model $payable, Participant $participant, PaymentPurpose $purpose, int $amount): Payment
    {
        $payment = new Payment(['participant_id' => $participant->id, 'purpose' => $purpose, 'amount' => $amount, 'currency' => 'INR', 'method' => PaymentMethod::Onspot]);
        $payment->payable()->associate($payable);
        $payment->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => now()])->save();

        return $payment;
    }

    private function departmentAdmin(): User
    {
        $department = Department::factory()->create();
        $this->mine->forceFill(['department_id' => $department->id])->save();
        $user = User::factory()->create();
        $user->assignRole(Role::DepartmentAdmin->value);
        $user->departments()->attach($department);

        return $user;
    }

    public function test_scoped_staff_see_only_payments_for_their_events(): void
    {
        $user = $this->departmentAdmin();

        $this->assertEqualsCanonicalizing(
            [$this->myEventFee->id, $this->myParticipantRegistrationFee->id],
            Payment::query()->managedBy($user)->pluck('id')->all(),
        );

        $this->actingAs($user);
        Livewire::test(ListPayments::class)
            ->assertCanSeeTableRecords([$this->myEventFee, $this->myParticipantRegistrationFee])
            ->assertCanNotSeeTableRecords([$this->otherEventFee, $this->otherParticipantRegistrationFee]);
    }

    public function test_staff_who_manage_all_events_see_every_payment(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListPayments::class)->assertCanSeeTableRecords(Payment::all());

        $overall = Coordinator::factory()->overall()->create()->user;
        $this->assertSame(4, Payment::query()->managedBy($overall)->count());
    }

    public function test_receipts_of_other_events_are_forbidden(): void
    {
        $coordinator = Coordinator::factory()->create();
        $coordinator->events()->attach($this->mine);
        $user = $coordinator->user;
        $user->givePermissionTo('payments.view');

        $this->assertTrue($user->can('receipt', $this->myEventFee));
        $this->assertTrue($user->can('receipt', $this->myParticipantRegistrationFee));
        $this->assertFalse($user->can('receipt', $this->otherEventFee));
        $this->assertFalse($user->can('view', $this->otherParticipantRegistrationFee));

        // The payer can still download their own receipt.
        $this->assertTrue($this->otherEventFee->participant->user->can('receipt', $this->otherEventFee));
    }

    public function test_export_contains_only_scoped_rows(): void
    {
        $this->actingAs($this->departmentAdmin());

        $query = PaymentResource::getEloquentQuery();
        $rows = (new PaymentsExport($query))->query()->pluck('payments.id')->all();

        $this->assertEqualsCanonicalizing([$this->myEventFee->id, $this->myParticipantRegistrationFee->id], $rows);
    }

    public function test_financial_report_totals_are_scoped(): void
    {
        $user = $this->departmentAdmin();

        $report = app(FinancialReport::class)->build(new ReportScope($user));
        $collected = collect($report['stats'] ?? [])->firstWhere('label', __('Collected'));

        $this->assertNotNull($collected);
        $this->assertStringContainsString('500', (string) $collected['value'], 'Only ₹300 + ₹200 of this admin\'s events');
    }
}
