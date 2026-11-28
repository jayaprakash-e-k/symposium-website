<?php

namespace App\Mail;

use App\Models\ContactMessage;
use App\Settings\ContactSettings;
use Illuminate\Mail\Mailables\Address;

class ContactMessageMail extends BrandedMailable
{
    public function __construct(public ContactMessage $contactMessage) {}

    public function templateKey(): string
    {
        return 'contact.message';
    }

    protected function recipient(): array
    {
        return [__('Organising team'), app(ContactSettings::class)->email];
    }

    protected function replyToAddress(): ?Address
    {
        return new Address($this->contactMessage->email, $this->singleLine($this->contactMessage->name));
    }

    protected function templateVariables(): array
    {
        $m = $this->contactMessage;

        return [
            'message.name' => $m->name,
            'message.email' => $m->email,
            'message.subject' => mb_substr($m->subject, 0, 120),
            'message.body' => $this->blocks()->quote($m->message),
            'message.received_at' => $m->created_at?->format('d M Y, h:i A'),
            'details_table' => $this->blocks()->infoTable([
                __('Name') => $m->name,
                __('Email') => $m->email,
                __('Subject') => $m->subject,
                __('Received') => $m->created_at?->format('d M Y, h:i A'),
                __('IP address') => $m->ip_address,
            ]),
        ];
    }
}
