<?php

namespace App\Mail;

use App\Enums\PaperStatus;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Services\PdfService;
use Illuminate\Mail\Mailables\Attachment;

class PaperResultMail extends BrandedMailable
{
    public function __construct(public PaperSubmission $paper, public Participant $recipient) {}

    public function templateKey(): string
    {
        return $this->isSelected() ? 'paper.selected' : 'paper.rejected';
    }

    protected function recipient(): array
    {
        $this->recipient->loadMissing('user');

        return [$this->recipient->user->name, $this->recipient->user->email];
    }

    protected function templateVariables(): array
    {
        $paper = $this->paper->loadMissing('event', 'registration.members.participant.user');
        $event = $paper->event;
        $selected = $this->isSelected();

        return [
            'paper.title' => $paper->title,
            'paper.status' => $paper->status->getLabel(),
            'event.name' => $event->name,
            'event.date' => $this->dateTime($event->starts_at),
            'event.venue' => $event->venue,
            'team.members' => $paper->registration->members->map(fn ($m) => $m->participant->user->name)->implode(', '),
            'action_url' => route('registrations.show', $paper->event_registration_id),
            'details_table' => $this->blocks()->infoTable([
                __('Title') => $paper->title,
                __('Event') => $event->name,
                __('Presentation') => $selected ? $this->dateTime($event->starts_at) : null,
                __('Venue') => $selected ? $event->venue : null,
                __('Result') => $paper->status->getLabel(),
            ]),
        ];
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->isSelected()) {
            return [];
        }

        $paper = $this->paper;

        return [
            Attachment::fromData(fn (): string => app(PdfService::class)->paperSelectionLetter($paper)->output(), 'selection-letter.pdf')
                ->withMime('application/pdf'),
        ];
    }

    private function isSelected(): bool
    {
        return $this->paper->status === PaperStatus::Selected;
    }
}
