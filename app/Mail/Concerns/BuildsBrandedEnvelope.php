<?php

namespace App\Mail\Concerns;

use App\Settings\MailSettings;
use App\Settings\SymposiumSettings;
use App\Support\FormData;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;

trait BuildsBrandedEnvelope
{
    protected function brandedEnvelope(string $subject, ?Address $replyTo = null): Envelope
    {
        $settings = app(MailSettings::class);

        $fromAddress = $settings->from_address ?: FormData::textOf(config('mail.from.address'));
        $fromName = $settings->from_name ?: (app(SymposiumSettings::class)->fullName() ?: FormData::textOf(config('mail.from.name')));

        $replyTos = $replyTo !== null
            ? [$replyTo]
            : ($settings->reply_to ? [new Address($settings->reply_to, $fromName)] : []);

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $replyTos,
            subject: $this->singleLine($subject),
        );
    }

    protected function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $value));
    }
}
