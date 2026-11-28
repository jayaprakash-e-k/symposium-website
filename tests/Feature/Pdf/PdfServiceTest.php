<?php

namespace Tests\Feature\Pdf;

use App\Enums\PaperStatus;
use App\Mail\Support\Theme;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Services\PdfService;
use App\Settings\BrandingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PdfServiceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function participant_pass_renders(): void
    {
        $registration = EventRegistration::factory()->create();

        $this->assertPdf(app(PdfService::class)->participantPass($registration->leader)->output());
    }

    #[Test]
    public function participant_list_renders_for_collections_and_plain_iterables(): void
    {
        Participant::factory()->count(3)->create();

        $service = app(PdfService::class);

        $this->assertPdf($service->participantList(Participant::query()->get(), 'All participants')->output());
        $this->assertPdf($service->participantList(Participant::query()->with('user')->get()->all(), 'Array input')->output());
        $this->assertPdf($service->participantList([], 'Empty')->output());
    }

    #[Test]
    public function paper_selection_letter_renders(): void
    {
        $event = Event::factory()->papers()->create();
        $registration = EventRegistration::factory()->for($event)->create();
        $paper = PaperSubmission::query()->create([
            'event_registration_id' => $registration->id,
            'event_id' => $event->id,
            'title' => 'Quantum Routing',
            'abstract' => 'Abstract',
            'status' => PaperStatus::Selected,
        ]);

        $this->assertPdf(app(PdfService::class)->paperSelectionLetter($paper)->output());
    }

    #[Test]
    public function participation_and_winner_certificates_render(): void
    {
        $registration = EventRegistration::factory()->create();
        $result = EventResult::query()->create(['event_id' => $registration->event_id, 'position' => 2, 'event_registration_id' => $registration->id]);

        $service = app(PdfService::class);

        $this->assertPdf($service->certificate($registration->leader, $registration->event)->output());
        $this->assertPdf($service->certificate($registration->leader, $registration->event, $result)->output());
    }

    #[Test]
    public function logos_from_the_public_disk_are_embedded_and_missing_logos_are_ignored(): void
    {
        Storage::fake('public');
        Storage::disk('public')->putFileAs('branding', UploadedFile::fake()->image('logo.png', 120, 120), 'logo.png');

        $this->settings(BrandingSettings::class, ['college_logo' => 'branding/logo.png', 'symposium_logo' => 'branding/missing.png']);

        $participant = Participant::factory()->create();

        $html = view('pdf.participant-pass', [
            'participant' => $participant->load('user', 'events'),
            'events' => collect(),
            'theme' => app(Theme::class),
            'documentTitle' => 'Pass',
            'logo' => app(Theme::class)->logoDataUri(),
            'collegeLogo' => null,
            'accreditationLogo' => null,
        ])->render();

        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertPdf(app(PdfService::class)->participantPass($participant)->output());
    }

    private function assertPdf(string $output): void
    {
        $this->assertNotSame('', $output);
        $this->assertStringStartsWith('%PDF', $output);
    }
}
