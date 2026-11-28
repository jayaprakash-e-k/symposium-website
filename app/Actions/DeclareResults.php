<?php

namespace App\Actions;

use App\Exceptions\DomainRuleException;
use App\Mail\WinnerMail;
use App\Models\Event;
use App\Models\EventResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Records 1st/2nd/3rd place for an event and notifies every winning team member.
 */
class DeclareResults
{
    /**
     * @param  array<int, int|null>  $placements  position => event_registration_id
     */
    public function handle(Event $event, array $placements, bool $notify = true): void
    {
        $placements = array_filter($placements, fn ($id) => filled($id));

        if (count($placements) !== count(array_unique($placements))) {
            throw new DomainRuleException('A team can only hold one position.');
        }

        $valid = $event->registrations()->whereKey(array_values($placements))->pluck('id');

        if ($valid->count() !== count($placements)) {
            throw new DomainRuleException('Winners must be registrations for this event.');
        }

        DB::transaction(function () use ($event, $placements): void {
            $event->results()->delete();

            foreach ($placements as $position => $registrationId) {
                $event->results()->create([
                    'position' => (int) $position,
                    'event_registration_id' => (int) $registrationId,
                ]);
            }
        });

        if ($notify) {
            $this->notify($event);
        }
    }

    public function notify(Event $event): void
    {
        $results = $event->results()->with('registration.members.participant.user')->get();

        foreach ($results as $result) {
            /** @var EventResult $result */
            foreach ($result->registration->members as $member) {
                try {
                    Mail::to($member->participant->user)->send(new WinnerMail($result, $member->participant));
                } catch (Throwable $e) {
                    report($e);
                }
            }

            $result->forceFill(['notified_at' => now()])->save();
        }
    }
}
