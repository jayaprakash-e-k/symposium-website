<?php

namespace App\Mail;

use App\Enums\PaymentStatus;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Support\Money;

class EventRegistrationConfirmedMail extends BrandedMailable
{
    public function __construct(public EventRegistration $registration, public Participant $recipient) {}

    public function templateKey(): string
    {
        return 'registration.confirmed';
    }

    protected function recipient(): array
    {
        $this->recipient->loadMissing('user');

        return [$this->recipient->user->name, $this->recipient->user->email];
    }

    protected function templateVariables(): array
    {
        $registration = $this->registration->loadMissing('event', 'members.participant.user', 'leader.user');
        $event = $registration->event;
        $members = $registration->members;

        $amountDue = $registration->amountDue();
        $amountPaid = (int) $registration->payments()->where('status', PaymentStatus::Paid)->sum('amount');
        $balance = max(0, $amountDue - $amountPaid);

        $isLeader = $registration->leader_id === $this->recipient->getKey();

        $paymentPanel = match (true) {
            $amountDue <= 0 => null,
            $balance > 0 => $this->blocks()->panel('warning', __('Payment due: :amount', ['amount' => Money::format($balance)]), __('The event fee can be paid online from your dashboard or at the registration desk on the event day.')),
            default => $this->blocks()->panel('success', __('Fee paid: :amount', ['amount' => Money::format($amountPaid)]), __('Thank you — your payment has been received.')),
        };

        return [
            'event.name' => $event->name,
            'event.date' => $this->dateTime($event->starts_at),
            'event.venue' => $event->venue,
            'team.name' => $registration->team_name,
            'team.leader' => $registration->leader->user->name,
            'team.members' => $members->map(fn ($m) => $m->participant->user->name)->implode(', '),
            'registration.number' => '#'.$registration->getKey(),
            'registration.status' => $registration->status->getLabel(),
            'amount_due' => $balance > 0 ? Money::format($balance) : null,
            'intro' => $isLeader
                ? __('Your registration has been confirmed. Here are the details:')
                : __(':leader has added you to their team. Here are the details:', ['leader' => $registration->leader->user->name]),
            'action_url' => route('registrations.show', $registration),
            'details_table' => $this->blocks()->infoTable([
                __('Event') => $event->name,
                __('Date & time') => $this->dateTime($event->starts_at),
                __('Venue') => $event->venue,
                __('Team name') => $registration->team_name,
                __('Registration no.') => '#'.$registration->getKey(),
                __('Status') => $registration->status->getLabel(),
            ]),
            'team_table' => $members->count() > 1
                ? $this->blocks()->membersTable($members->map(fn ($m) => [
                    'name' => $m->participant->user->name,
                    'code' => $m->participant->code,
                    'leader' => $m->participant_id === $registration->leader_id,
                ]), __('Team members'))
                : null,
            'payment_panel' => $paymentPanel,
            'rules_block' => $this->blocks()->textBlock(__('Rules'), $event->rules),
        ];
    }
}
