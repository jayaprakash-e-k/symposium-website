<?php

namespace App\Mail;

use App\Models\IssuedCertificate;
use App\Services\PdfService;
use Illuminate\Mail\Mailables\Attachment;

class CertificateMail extends BrandedMailable
{
    public function __construct(public IssuedCertificate $certificate) {}

    public function templateKey(): string
    {
        return 'certificates.issued';
    }

    protected function recipient(): array
    {
        return [$this->certificate->recipient_name, $this->certificate->recipient_email];
    }

    protected function templateVariables(): array
    {
        $title = $this->certificate->type->title();
        $event = (string) ($this->certificate->data['event.name'] ?? '');

        return [
            'certificate.title' => $title,
            'certificate.title_lower' => mb_strtolower($title),
            'certificate.for' => $event !== '' ? $event : (string) ($this->certificate->data['symposium.full_name'] ?? ''),
            'certificate.code' => $this->certificate->code,
            'certificate.verify_url' => $this->certificate->verifyUrl(),
            'event.name' => $event,
        ];
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $certificate = $this->certificate;

        return [
            Attachment::fromData(fn (): string => app(PdfService::class)->certificate($certificate)->output(), $certificate->fileName())
                ->withMime('application/pdf'),
        ];
    }
}
