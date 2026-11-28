<?php

namespace App\Mail;

use App\Mail\Concerns\BuildsBrandedEnvelope;
use App\Mail\Support\Theme;
use App\Services\Mail\RenderedTemplate;
use App\Settings\MailSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * An already-rendered template (announcements and test sends) inside the branded layout.
 * Sent synchronously: broadcasts run inside their own queued job.
 */
class CustomMail extends Mailable
{
    use BuildsBrandedEnvelope, Queueable, SerializesModels;

    public function __construct(public RenderedTemplate $rendered) {}

    public function envelope(): Envelope
    {
        return $this->brandedEnvelope($this->rendered->subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.template',
            text: 'mail.text.template',
            with: [
                'subjectLine' => $this->rendered->subject,
                'bodyHtml' => $this->rendered->html,
                'bodyText' => $this->rendered->text,
                'preheader' => $this->rendered->preheader,
                'theme' => app(Theme::class),
                'mailSignature' => app(MailSettings::class)->signature,
            ],
        );
    }
}
