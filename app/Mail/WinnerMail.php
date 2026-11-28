<?php

namespace App\Mail;

use App\Models\EventResult;
use App\Models\Participant;
use App\Services\Certificates\CertificateIssuer;
use App\Services\PdfService;
use Illuminate\Mail\Mailables\Attachment;

class WinnerMail extends BrandedMailable
{
    public function __construct(public EventResult $result, public Participant $recipient) {}

    public function templateKey(): string
    {
        return 'results.winner';
    }

    protected function recipient(): array
    {
        $this->recipient->loadMissing('user');

        return [$this->recipient->user->name, $this->recipient->user->email];
    }

    protected function templateVariables(): array
    {
        $result = $this->result->loadMissing('event', 'registration.members.participant.user', 'registration.leader.user');
        $position = $result->positionLabel();

        return [
            'position' => $position,
            'position_lower' => mb_strtolower($position),
            'event.name' => $result->event->name,
            'team.name' => $result->registration->label(),
            'trophy_box' => $this->blocks()->highlight('🏆', $position, $result->event->name),
        ];
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $result = $this->result;
        $recipient = $this->recipient;

        return [
            Attachment::fromData(fn (): string => app(PdfService::class)->certificate(app(CertificateIssuer::class)->winnerCertificate($result, $recipient))->output(), 'certificate-'.$recipient->code.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
