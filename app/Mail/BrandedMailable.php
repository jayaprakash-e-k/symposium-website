<?php

namespace App\Mail;

use App\Mail\Concerns\BuildsBrandedEnvelope;
use App\Mail\Support\Theme;
use App\Services\Mail\MailBlocks;
use App\Services\Mail\RenderedTemplate;
use App\Services\Mail\TemplateMailer;
use App\Services\Mail\TemplateRepository;
use App\Settings\MailSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Queue\Factory as Queue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\SentMessage;
use Illuminate\Queue\SerializesModels;

/**
 * Base for every application e-mail. Subject and body come from the admin-editable
 * template (App\Services\Mail\TemplateRegistry key), rendered inside the branded layout.
 * Delivery is queued and dispatched only after the surrounding transaction commits.
 */
abstract class BrandedMailable extends Mailable implements ShouldQueue
{
    use BuildsBrandedEnvelope, Queueable, SerializesModels;

    /**
     * Registry key of the template this email uses.
     */
    abstract public function templateKey(): string;

    /**
     * Values for the template's variables (common values are added automatically).
     *
     * @return array<string, string|Htmlable|null>
     */
    abstract protected function templateVariables(): array;

    /**
     * The person receiving the mail, for the {{ recipient.* }} variables.
     *
     * @return array{0: string|null, 1: string|null}
     */
    abstract protected function recipient(): array;

    /**
     * Queued mail is only dispatched once the surrounding database transaction commits.
     */
    public function queue(Queue $queue): mixed
    {
        $this->afterCommit();

        return parent::queue($queue);
    }

    /**
     * Templates an admin switched off (where allowed) are silently skipped.
     *
     * @param  MailFactory|Mailer  $mailer
     */
    public function send($mailer): ?SentMessage
    {
        if (! app(TemplateRepository::class)->isEnabled($this->templateKey())) {
            return null;
        }

        return parent::send($mailer);
    }

    public function envelope(): Envelope
    {
        return $this->brandedEnvelope($this->renderedTemplate()->subject, $this->replyToAddress());
    }

    public function content(): Content
    {
        $rendered = $this->renderedTemplate();

        return new Content(
            view: 'mail.template',
            text: 'mail.text.template',
            with: [
                'subjectLine' => $rendered->subject,
                'bodyHtml' => $rendered->html,
                'bodyText' => $rendered->text,
                'preheader' => $rendered->preheader,
                'theme' => app(Theme::class),
                'mailSignature' => app(MailSettings::class)->signature,
            ],
        );
    }

    public function renderedTemplate(): RenderedTemplate
    {
        $mailer = app(TemplateMailer::class);
        [$name, $email] = $this->recipient();

        return $mailer->render($this->templateKey(), [
            ...$mailer->commonValues($name, $email),
            ...$this->templateVariables(),
        ]);
    }

    protected function replyToAddress(): ?Address
    {
        return null;
    }

    protected function blocks(): MailBlocks
    {
        return app(TemplateMailer::class)->blocks();
    }

    protected function dateTime(?\DateTimeInterface $date): ?string
    {
        return $date?->format('D, d M Y · h:i A');
    }
}
