<?php

namespace Tests\Feature\Certificates;

use App\Enums\Attendance;
use App\Enums\CertificateType;
use App\Enums\RegistrationStatus;
use App\Mail\CertificateMail;
use App\Mail\WinnerMail;
use App\Models\CertificateTemplate;
use App\Models\Coordinator;
use App\Models\Department;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\IssuedCertificate;
use App\Models\Participant;
use App\Services\Certificates\CertificateIssuer;
use App\Services\PdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CertificateIssuingTest extends TestCase
{
    use RefreshDatabase;

    private function issuer(): CertificateIssuer
    {
        return app(CertificateIssuer::class);
    }

    private function present(EventRegistration $registration): void
    {
        $registration->members()->update(['attendance' => Attendance::Present->value]);
    }

    public function test_participation_certificates_go_only_to_present_members_of_active_registrations(): void
    {
        $event = Event::factory()->create(['name' => 'Code Relay']);
        [$present, $absent, $cancelled] = EventRegistration::factory()->count(3)->for($event)->create();
        $this->present($present);
        $absent->members()->update(['attendance' => Attendance::Absent->value]);
        $this->present($cancelled);
        $cancelled->update(['status' => RegistrationStatus::Cancelled]);

        $counts = $this->issuer()->issueParticipation($event);

        $this->assertSame(['issued' => 1, 'existing' => 0], $counts);
        $certificate = IssuedCertificate::query()->sole();
        $this->assertSame($present->leader_id, $certificate->participant_id);
        $this->assertSame('Code Relay', $certificate->data['event.name']);
        $this->assertSame($present->leader->user->name, $certificate->recipient_name);
        $this->assertMatchesRegularExpression('/^[2-9A-HJ-NP-Z]{4}(-[2-9A-HJ-NP-Z]{4}){3}$/', $certificate->code);
    }

    public function test_issuing_is_idempotent(): void
    {
        $registration = EventRegistration::factory()->create();
        $this->present($registration);

        $this->issuer()->issueParticipation($registration->event);
        $code = IssuedCertificate::query()->value('code');

        $this->assertSame(['issued' => 0, 'existing' => 1], $this->issuer()->issueParticipation($registration->event));
        $this->assertSame(1, IssuedCertificate::query()->count());
        $this->assertSame($code, IssuedCertificate::query()->value('code'));
    }

    public function test_winner_certificates_follow_results_and_stale_ones_are_revoked(): void
    {
        $event = Event::factory()->team(1, 3)->create();
        [$a, $b] = EventRegistration::factory()->count(2)->for($event)->create();
        $a->members()->create(['event_id' => $event->id, 'participant_id' => Participant::factory()->create()->id]);

        $event->results()->create(['position' => 1, 'event_registration_id' => $a->id]);
        $this->assertSame(['issued' => 2, 'existing' => 0], $this->issuer()->issueWinners($event));
        $this->assertSame('First place', IssuedCertificate::query()->first()->data['position']);

        // Results change: b wins, a is second.
        $event->results()->delete();
        $event->results()->create(['position' => 1, 'event_registration_id' => $b->id]);
        $this->issuer()->issueWinners($event);

        $this->assertSame(2, IssuedCertificate::query()->whereNotNull('revoked_at')->count());
        $this->assertSame(CertificateIssuer::RESULTS_CHANGED, IssuedCertificate::query()->whereNotNull('revoked_at')->value('revoked_reason'));
        $this->assertSame($b->leader_id, IssuedCertificate::query()->valid()->sole()->participant_id);

        // a placed again (second) → its revoked certificates are restored with the new position.
        $event->results()->create(['position' => 2, 'event_registration_id' => $a->id]);
        $this->issuer()->issueWinners($event);

        $this->assertSame(3, IssuedCertificate::query()->valid()->count());
        $this->assertSame([1, 2, 2], IssuedCertificate::query()->valid()->orderBy('position')->pluck('position')->all());
        $this->assertSame('Second place', IssuedCertificate::query()->where('participant_id', $a->leader_id)->value('data')['position']);
    }

    public function test_coordinator_certificates(): void
    {
        $event = Event::factory()->create();
        $coordinator = Coordinator::factory()->create();
        $coordinator->events()->attach($event);

        $this->issuer()->issueCoordinators($event);

        $certificate = IssuedCertificate::query()->sole();
        $this->assertSame(CertificateType::Coordinator, $certificate->type);
        $this->assertSame($coordinator->user->name, $certificate->data['recipient.name']);
        $this->assertNull($certificate->participant_id);
    }

    public function test_template_resolution_prefers_event_then_department_then_site_default(): void
    {
        $department = Department::factory()->create();
        $event = Event::factory()->create(['department_id' => $department->id]);
        $site = CertificateTemplate::factory()->default()->create();
        $this->assertTrue($site->is($this->issuer()->templateFor(CertificateType::Participation, $event)));

        $forDepartment = CertificateTemplate::factory()->default()->create(['department_id' => $department->id]);
        $this->assertTrue($forDepartment->is($this->issuer()->templateFor(CertificateType::Participation, $event)));
        $this->assertTrue($site->fresh()->is_default, 'department default must not unset the site default');

        $chosen = CertificateTemplate::factory()->create();
        CertificateTemplate::assignToEvent($event, CertificateType::Participation, $chosen);
        $this->assertTrue($chosen->is($this->issuer()->templateFor(CertificateType::Participation, $event)));

        $chosen->update(['is_active' => false]);
        $this->assertTrue($forDepartment->is($this->issuer()->templateFor(CertificateType::Participation, $event)));
        $this->assertNull($this->issuer()->templateFor(CertificateType::Winner, $event));
    }

    public function test_only_one_default_per_type(): void
    {
        $first = CertificateTemplate::factory()->default()->create();
        $second = CertificateTemplate::factory()->default()->create();
        $winner = CertificateTemplate::factory()->winner()->default()->create();

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
        $this->assertTrue($winner->fresh()->is_default);
    }

    public function test_pdfs_render_for_template_and_classic_and_legacy_signature(): void
    {
        $registration = EventRegistration::factory()->create();
        $this->present($registration);
        $result = EventResult::query()->create(['event_id' => $registration->event_id, 'position' => 1, 'event_registration_id' => $registration->id]);

        // Classic (no template)
        $this->issuer()->issueParticipation($registration->event);
        $classic = IssuedCertificate::query()->sole();
        $this->assertNull($classic->certificate_template_id);
        $this->assertStringStartsWith('%PDF', app(PdfService::class)->certificate($classic)->output());

        // Designed template
        CertificateTemplate::factory()->winner()->default()->create();
        $this->issuer()->issueWinners($registration->event);
        $winner = IssuedCertificate::query()->where('type', 'winner')->sole();
        $this->assertNotNull($winner->certificate_template_id);
        $this->assertStringStartsWith('%PDF', app(PdfService::class)->certificate($winner)->output());

        // Legacy call signature (participant + event + result) still works.
        $this->assertStringStartsWith('%PDF', app(PdfService::class)->certificate($registration->leader, $registration->event, $result)->output());
    }

    public function test_email_is_queued_with_the_pdf_and_marks_emailed(): void
    {
        Mail::fake();
        $registration = EventRegistration::factory()->create();
        $this->present($registration);
        $this->issuer()->issueParticipation($registration->event);
        $certificate = IssuedCertificate::query()->sole();

        $this->assertTrue($this->issuer()->email($certificate));

        Mail::assertQueued(CertificateMail::class, fn (CertificateMail $mail): bool => $mail->hasTo($registration->leader->user->email));
        $this->assertNotNull($certificate->fresh()->emailed_at);

        $mail = new CertificateMail($certificate);
        $this->assertStringContainsString($certificate->code, $mail->render());
        $this->assertCount(1, $mail->attachments());
        $this->assertStringStartsWith('%PDF', $mail->attachments()[0]->attachWith(fn ($path) => '', fn ($data) => $data()));

        $this->issuer()->revoke($certificate, 'Issued by mistake');
        $this->assertFalse($this->issuer()->email($certificate->fresh()));
    }

    public function test_winner_mail_attaches_an_issued_certificate(): void
    {
        $registration = EventRegistration::factory()->create();
        $result = EventResult::query()->create(['event_id' => $registration->event_id, 'position' => 2, 'event_registration_id' => $registration->id]);

        $mail = new WinnerMail($result, $registration->leader);
        $pdf = $mail->attachments()[0]->attachWith(fn ($path) => '', fn ($data) => $data());

        $this->assertStringStartsWith('%PDF', $pdf);
        $certificate = IssuedCertificate::query()->sole();
        $this->assertSame(CertificateType::Winner, $certificate->type);
        $this->assertSame(2, $certificate->position);
    }

    public function test_reissue_refreshes_details_and_keeps_the_code(): void
    {
        $registration = EventRegistration::factory()->create();
        $this->present($registration);
        $this->issuer()->issueParticipation($registration->event);
        $certificate = IssuedCertificate::query()->sole();
        $this->issuer()->revoke($certificate, 'Name misspelt');

        $registration->leader->user->update(['name' => 'Corrected Name']);
        $this->issuer()->reissue($certificate->fresh());

        $certificate->refresh();
        $this->assertFalse($certificate->isRevoked());
        $this->assertSame('Corrected Name', $certificate->recipient_name);
        $this->assertSame('Corrected Name', $certificate->data['participant.name']);
    }
}
