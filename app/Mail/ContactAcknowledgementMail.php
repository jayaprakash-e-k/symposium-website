<?php

namespace App\Mail;

use App\Models\ContactMessage;

class ContactAcknowledgementMail extends BrandedMailable
{
    public function __construct(public ContactMessage $contactMessage) {}

    public function templateKey(): string
    {
        return 'contact.acknowledgement';
    }

    protected function recipient(): array
    {
        return [$this->contactMessage->name, $this->contactMessage->email];
    }

    protected function templateVariables(): array
    {
        $m = $this->contactMessage;

        return [
            'message.name' => $m->name,
            'message.email' => $m->email,
            'message.subject' => $m->subject,
            'message.body' => $this->blocks()->quote($m->message),
            'message.received_at' => $m->created_at?->format('d M Y, h:i A'),
            'details_table' => $this->blocks()->infoTable([__('Subject') => $m->subject]),
        ];
    }
}
