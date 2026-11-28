<?php

namespace Tests\Feature\Signatures;

use App\Enums\Attendance;
use App\Enums\CertificateType;
use App\Enums\PaperStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Filament\Resources\CertificateTemplates\Pages\CreateCertificateTemplate;
use App\Filament\Resources\PaperSubmissions\Pages\ListPaperSubmissions;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Mail\PaymentReceiptMail;
use App\Models\CertificateTemplate;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\IssuedCertificate;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Signatory;
use App\Models\User;
use App\Services\Certificates\CertificateIssuer;
use App\Services\Certificates\CertificatePresets;
use App\Services\Certificates\CertificateRenderer;
use App\Services\PdfService;
use App\Settings\SignatureSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SignedDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function imageCount(string $pdf): int
    {
        return substr_count($pdf, '/Subtype /Image');
    }

    private function paper(PaperStatus $status = PaperStatus::Selected): PaperSubmission
    {
        $registration = EventRegistration::factory()->for(Event::factory()->papers()->create(['name' => 'Paper Presentation']))->create();

        return PaperSubmission::query()->create([
            'event_registration_id' => $registration->id, 'event_id' => $registration->event_id,
            'title' => 'Edge AI for crops', 'abstract' => 'x', 'status' => $status->value,
        ]);
    }

    private function payment(Participant $participant, PaymentStatus $status = PaymentStatus::Paid, PaymentMethod $method = PaymentMethod::Onspot, ?string $createdAt = null): Payment
    {
        $payment = new Payment(['participant_id' => $participant->id, 'purpose' => PaymentPurpose::RegistrationFee, 'amount' => 20000, 'currency' => 'INR', 'method' => $method]);
        $payment->payable()->associate($participant);
        $payment->forceFill(['status' => $status, 'paid_at' => $status === PaymentStatus::Paid ? now() : null])->save();

        if ($createdAt !== null) {
            $payment->forceFill(['created_at' => now()->modify($createdAt)])->saveQuietly();
        }

        return $payment;
    }

    public function test_classic_certificate_prints_the_chosen_signatures_and_falls_back_to_labels(): void
    {
        $registration = EventRegistration::factory()->create();
        $registration->members()->update(['attendance' => Attendance::Present->value]);
        $values = ['recipient.name' => 'Asha', 'certificate.verify_url' => ''];
        $renderer = app(CertificateRenderer::class);

        $unsigned = $renderer->render(null, CertificateType::Participation, $values, 'x')->output();

        $principal = Signatory::factory()->create(['name' => 'Dr. S. Anand']);
        $this->settings(SignatureSettings::class, ['certificate_signatory_ids' => [$principal->id]]);
        $signed = app(CertificateRenderer::class)->render(null, CertificateType::Participation, $values, 'x')->output();

        $this->assertGreaterThan($this->imageCount($unsigned), $this->imageCount($signed));

        app(CertificateIssuer::class)->issueParticipation($registration->event);
        $this->assertSame([$principal->id], IssuedCertificate::query()->sole()->signatory_ids);
    }

    public function test_template_signature_slots_render_and_issued_certificates_keep_their_signatory(): void
    {
        $first = Signatory::factory()->create(['name' => 'Dr. First']);
        $second = Signatory::factory()->create(['name' => 'Dr. Second']);
        $template = CertificateTemplate::factory()->create([
            'is_default' => true,
            'signatures' => [['signatory_id' => $first->id, 'x_mm' => 30, 'y_mm' => 160, 'width_mm' => 60, 'height_mm' => 15, 'size_pt' => 9, 'font' => 'sans', 'color' => '#111827', 'align' => 'center', 'show_name' => true, 'show_designation' => true, 'show_line' => true]],
        ]);
        $registration = EventRegistration::factory()->create();
        $registration->members()->update(['attendance' => Attendance::Present->value]);
        app(CertificateIssuer::class)->issueParticipation($registration->event);
        $certificate = IssuedCertificate::query()->sole();

        $this->assertSame([$first->id], $certificate->signatory_ids);
        $this->assertGreaterThan(0, $this->imageCount(app(PdfService::class)->certificate($certificate)->output()));

        // The template now uses another signatory; the issued certificate keeps the original one.
        $template->update(['signatures' => [[...$template->signatures[0], 'signatory_id' => $second->id]]]);
        $first->update(['is_active' => false]);
        $renderer = app(CertificateRenderer::class);

        $this->assertSame('Dr. First', $renderer->templateSignatures($template->fresh(), $certificate->signatory_ids)[0]['name']);
        $this->assertSame('Dr. Second', $renderer->templateSignatures($template->fresh())[0]['name']);
    }

    public function test_designer_saves_signature_slots_and_previews_them(): void
    {
        $signatory = Signatory::factory()->create(['name' => 'Dr. Preview']);
        $this->actingAs(User::factory()->admin()->create()->refresh());
        $slot = ['signatory_id' => $signatory->id, 'x_mm' => 30, 'y_mm' => 160, 'width_mm' => 60, 'height_mm' => 15, 'size_pt' => 9, 'font' => 'sans', 'color' => '#334155', 'align' => 'center', 'show_name' => true, 'show_designation' => false, 'show_line' => false];
        $data = [
            'name' => 'Signed', 'type' => CertificateType::Participation->value, 'orientation' => 'landscape', 'is_default' => false, 'is_active' => true,
            'fields' => [['content' => '{{ participant.name }}', 'x_mm' => 20, 'y_mm' => 90, 'width_mm' => 257, 'size_pt' => 28, 'font' => 'serif', 'color' => '#112233', 'align' => 'center', 'bold' => true, 'italic' => false, 'uppercase' => false]],
            'qr' => ['enabled' => false, 'x_mm' => 250, 'y_mm' => 170, 'size_mm' => 26],
        ];

        Livewire::test(CreateCertificateTemplate::class)
            ->fillForm([...$data, 'signatures' => [[...$slot, 'x_mm' => 400]]])
            ->call('create')
            ->assertHasFormErrors();

        Livewire::test(CreateCertificateTemplate::class)
            ->fillForm([...$data, 'signatures' => [$slot]])
            ->assertSee('Dr. Preview')
            ->assertSee(route('signatures.image', $signatory))
            ->call('create')
            ->assertHasNoFormErrors();

        $template = CertificateTemplate::query()->where('name', 'Signed')->sole();
        $this->assertSame($signatory->id, $template->signatures[0]['signatory_id']);
        $this->assertFalse($template->signatures[0]['show_line']);
        $this->assertSame('#334155', $template->signatures[0]['color']);
    }

    public function test_gallery_designs_get_signature_slots_for_the_configured_signatories(): void
    {
        $a = Signatory::factory()->create();
        $b = Signatory::factory()->create();
        $this->settings(SignatureSettings::class, ['certificate_signatory_ids' => [$a->id, $b->id]]);

        $template = app(CertificatePresets::class)->createTemplate('navy-gold', CertificateType::Participation);

        $this->assertSame([$a->id, $b->id], array_column($template->signatures, 'signatory_id'));
        $this->assertNotContains('Principal', array_column($template->fields, 'content'));
        $this->assertStringStartsWith('%PDF', app(CertificateRenderer::class)->preview($template)->output());
    }

    public function test_selection_letter_downloads_for_members_and_scoped_staff_only(): void
    {
        $signatory = Signatory::factory()->create();
        $this->settings(SignatureSettings::class, ['letter_signatory_ids' => [$signatory->id]]);
        $paper = $this->paper();
        $member = $paper->registration->leader->user;

        $response = $this->actingAs($member)->get(route('papers.selection-letter', $paper))->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString(PdfService::selectionLetterFilename($paper), (string) $response->headers->get('Content-Disposition'));
        $this->assertGreaterThan(0, $this->imageCount($response->getContent()));

        $stranger = Participant::factory()->create()->user;
        $this->actingAs($stranger)->get(route('papers.selection-letter', $paper))->assertForbidden();

        $pending = $this->paper(PaperStatus::Pending);
        $this->actingAs($pending->registration->leader->user)->get(route('papers.selection-letter', $pending))->assertForbidden();

        $coordinator = Coordinator::factory()->create();
        $this->assertFalse(Gate::forUser($coordinator->user->refresh())->allows('selectionLetter', $paper));
        $coordinator->events()->attach($paper->event_id);
        $this->assertTrue(Gate::forUser($coordinator->user->refresh())->allows('selectionLetter', $paper));
    }

    public function test_admin_downloads_the_selection_letter_from_paper_submissions(): void
    {
        $paper = $this->paper();
        $pending = $this->paper(PaperStatus::Pending);
        $this->actingAs(User::factory()->admin()->create()->refresh());

        Livewire::test(ListPaperSubmissions::class)
            ->assertTableActionVisible('selectionLetter', $paper)
            ->assertTableActionHidden('selectionLetter', $pending)
            ->callTableAction('selectionLetter', $paper)
            ->assertFileDownloaded(PdfService::selectionLetterFilename($paper));
    }

    public function test_receipts_are_signed_and_downloadable_by_the_payer_and_payment_staff_only(): void
    {
        $treasurer = Signatory::factory()->create(['designation' => 'Treasurer']);
        $this->settings(SignatureSettings::class, ['receipt_signatory_id' => $treasurer->id]);
        $participant = Participant::factory()->create();
        $paid = $this->payment($participant);
        $unpaid = $this->payment($participant, PaymentStatus::Created, PaymentMethod::Razorpay);

        $response = $this->actingAs($participant->user)->get(route('payments.receipt', $paid))->assertOk();
        $this->assertStringContainsString($paid->receiptNumber(), (string) $response->headers->get('Content-Disposition'));
        $this->assertGreaterThan(0, $this->imageCount($response->getContent()));
        $this->get(route('payments.receipt', $unpaid))->assertForbidden();
        $this->get(route('payments.index'))->assertOk()->assertSee(route('payments.receipt', $paid));

        $other = Participant::factory()->create();
        $this->actingAs($other->user)->get(route('payments.receipt', $paid))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create()->refresh());
        Livewire::test(ListPayments::class)
            ->callTableAction('receipt', $paid)
            ->assertFileDownloaded(PdfService::receiptFilename($paid));

        $attachments = (new PaymentReceiptMail($paid))->attachments();
        $this->assertCount(1, $attachments);
        $this->assertCount(0, (new PaymentReceiptMail($unpaid))->attachments());
    }

    public function test_abandoned_online_checkouts_are_hidden_and_later_expired(): void
    {
        $participant = Participant::factory()->create();
        $paid = $this->payment($participant, PaymentStatus::Paid, PaymentMethod::Razorpay, '-3 days');
        $recent = $this->payment($participant, PaymentStatus::Created, PaymentMethod::Razorpay, '-5 minutes');
        $stale = $this->payment($participant, PaymentStatus::Created, PaymentMethod::Razorpay, '-2 hours');
        $old = $this->payment($participant, PaymentStatus::Created, PaymentMethod::Razorpay, '-2 days');
        $desk = $this->payment($participant, PaymentStatus::Created, PaymentMethod::Onspot, '-2 days');

        $visible = $participant->payments()->visibleToParticipant()->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$paid->id, $recent->id, $desk->id], $visible);

        $this->artisan('payments:expire-abandoned')->assertSuccessful();

        $this->assertSame(PaymentStatus::Expired, $old->fresh()->status);
        $this->assertSame(PaymentStatus::Created, $stale->fresh()->status, 'only checkouts older than a day expire');
        $this->assertSame(PaymentStatus::Created, $recent->fresh()->status);
        $this->assertSame(PaymentStatus::Created, $desk->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $paid->fresh()->status);
        $this->assertDatabaseCount('payments', 5);
    }
}
