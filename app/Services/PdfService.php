<?php

namespace App\Services;

use App\Mail\Support\Theme;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Settings\SymposiumSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\URL;

/**
 * Branded PDF documents rendered with dompdf (remote resources disabled; logos are embedded).
 */
class PdfService
{
    public function __construct(private Theme $theme, private QrCodeService $qr) {}

    public function participantPass(Participant $participant): PdfDocument
    {
        $participant->loadMissing('user', 'events');
        $checkInUrl = $this->checkInUrl($participant);

        return $this->render('pdf.participant-pass', [
            'participant' => $participant,
            'events' => $participant->events->sortBy('starts_at')->values(),
            'checkInUrl' => $checkInUrl,
            'qr' => $this->qr->pngDataUri($checkInUrl, 420),
        ], 'a5', 'portrait', 'Participant pass '.$participant->code);
    }

    /**
     * Signed link encoded in the pass QR; opens the staff check-in screen for this participant.
     */
    public function checkInUrl(Participant $participant): string
    {
        return URL::temporarySignedRoute(
            'checkin.link',
            now()->addDays((int) config('symposium.checkin_link_days', 120)),
            ['participant' => $participant->code],
        );
    }

    /**
     * Printable A4 poster with a QR code (venue or per-event on-spot registration).
     */
    public function qrPoster(string $url, string $heading, ?string $subheading = null): PdfDocument
    {
        return $this->render('pdf.qr-poster', [
            'url' => $url,
            'heading' => $heading,
            'subheading' => $subheading,
            'qr' => $this->qr->pngDataUri($url, 900),
        ], 'a4', 'portrait', $heading);
    }

    /**
     * @param  iterable<int, Participant>  $participants
     */
    public function participantList(iterable $participants, string $title): PdfDocument
    {
        $list = $participants instanceof EloquentCollection
            ? $participants->loadMissing('user')
            : collect($participants);

        return $this->render('pdf.participant-list', [
            'participants' => $list->values(),
            'title' => $title,
        ], 'a4', 'landscape', $title);
    }

    public function paperSelectionLetter(PaperSubmission $paper): PdfDocument
    {
        $paper->loadMissing('event', 'registration.leader.user', 'registration.members.participant.user');

        return $this->render('pdf.paper-selection-letter', [
            'paper' => $paper,
            'event' => $paper->event,
            'registration' => $paper->registration,
        ], 'a4', 'portrait', 'Selection letter');
    }

    public function certificate(Participant $participant, Event $event, ?EventResult $result = null): PdfDocument
    {
        $participant->loadMissing('user');

        return $this->render('pdf.certificate', [
            'participant' => $participant,
            'event' => $event,
            'result' => $result,
            'signatories' => collect(app(SymposiumSettings::class)->certificate_signatories)
                ->map(fn ($label): string => trim((string) $label))->filter()->take(4)->values()->all(),
        ], 'a4', 'landscape', 'Certificate '.$participant->code);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, array $data, string $paper, string $orientation, string $title): PdfDocument
    {
        return Pdf::loadView($view, $data + [
            'theme' => $this->theme,
            'documentTitle' => $title,
            'logo' => $this->theme->logoDataUri('symposium'),
            'collegeLogo' => $this->theme->logoDataUri('college'),
            'accreditationLogo' => $this->theme->logoDataUri('accreditation'),
        ])
            ->setPaper($paper, $orientation)
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ])
            ->addInfo(['Title' => $title]);
    }
}
