<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationMode;
use App\Enums\RegistrationStatus;
use App\Exceptions\DomainRuleException;
use App\Mail\EventRegistrationConfirmedMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\RegistrationMember;
use App\Services\Payments\PaymentGateway;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use App\Support\FormData;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EventRegistrationService
{
    public function __construct(
        private RegistrationSettings $registration,
        private ScheduleSettings $schedule,
        private PaymentGateway $gateway,
    ) {}

    /**
     * Register a participant (and, for team events, their teammates) for an event.
     *
     * @param  array<int, string>  $memberCodes  participant codes of the other team members
     */
    public function register(Participant $leader, Event $event, ?string $teamName = null, array $memberCodes = [], bool $byStaff = false, bool $onspot = false): EventRegistration
    {
        if ($onspot) {
            // Walk-in via QR: the online registration window does not apply; fees are paid at the desk.
            if (! $this->registration->onspot_self_registration) {
                throw new DomainRuleException('On-spot registration is not available.');
            }
        } elseif (! $byStaff) {
            $this->assertSelfRegistrationAllowed($leader);
        }

        $members = $this->resolveMembers($leader, $memberCodes);
        $this->assertTeamSize($event, $members->count() + 1);

        try {
            $registration = DB::transaction(function () use ($leader, $event, $teamName, $members, $byStaff, $onspot): EventRegistration {
                /** @var Event $event */
                $event = Event::query()->whereKey($event->getKey())->lockForUpdate()->firstOrFail();

                if (! $byStaff && ! $event->acceptsRegistrations()) {
                    throw new DomainRuleException('Registrations for this event are closed.');
                }

                if ($event->isFull()) {
                    throw new DomainRuleException('This event is full.');
                }

                $everyone = $members->prepend($leader);
                $this->assertNoneRegistered($event, $everyone);
                $this->assertEventLimit($everyone);

                $amount = $event->feeFor($everyone->count());

                $registration = $event->registrations()->create([
                    'leader_id' => $leader->getKey(),
                    'team_name' => $event->is_team ? ($teamName ?: null) : null,
                    'status' => $amount > 0 && $this->gateway->isAvailable() && ! $byStaff && ! $onspot
                        ? RegistrationStatus::PendingPayment
                        : RegistrationStatus::Confirmed,
                ]);

                foreach ($everyone as $participant) {
                    $registration->members()->create([
                        'event_id' => $event->getKey(),
                        'participant_id' => $participant->getKey(),
                    ]);
                }

                return $registration;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainRuleException('One of the team members is already registered for this event.');
        }

        if ($registration->status === RegistrationStatus::Confirmed) {
            $this->sendConfirmation($registration);
        }

        return $registration;
    }

    public function cancel(EventRegistration $registration, Participant $actor): void
    {
        if (! $registration->isLedBy($actor)) {
            throw new DomainRuleException('Only the team leader can cancel this registration.');
        }

        $this->assertEditable($registration);

        DB::transaction(function () use ($registration): void {
            $registration->payments()->where('status', '!=', PaymentStatus::Paid)->delete();
            $registration->delete();
        });
    }

    public function addMember(EventRegistration $registration, Participant $actor, string $code): RegistrationMember
    {
        if (! $registration->isLedBy($actor)) {
            throw new DomainRuleException('Only the team leader can change the team.');
        }

        $this->assertEditable($registration);
        $event = $registration->event;

        if (! $event->is_team) {
            throw new DomainRuleException('This is an individual event.');
        }

        $member = $this->resolveMembers($actor, [$code])->first()
            ?? throw new DomainRuleException('No participant found with that ID.');
        $this->assertTeamSize($event, $registration->members()->count() + 1);
        $this->assertNoneRegistered($event, collect([$member]));
        $this->assertEventLimit(collect([$member]));

        try {
            return $registration->members()->create([
                'event_id' => $event->getKey(),
                'participant_id' => $member->getKey(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new DomainRuleException('That participant is already registered for this event.');
        }
    }

    public function removeMember(EventRegistration $registration, Participant $actor, RegistrationMember $member): void
    {
        if (! $registration->isLedBy($actor)) {
            throw new DomainRuleException('Only the team leader can change the team.');
        }

        $this->assertEditable($registration);

        if ($member->event_registration_id !== $registration->getKey() || $member->participant_id === $registration->leader_id) {
            throw new DomainRuleException('That member cannot be removed.');
        }

        if ($registration->members()->count() - 1 < $registration->event->min_team_size) {
            throw new DomainRuleException("This event needs at least {$registration->event->min_team_size} members.");
        }

        $member->delete();
    }

    public function sendConfirmation(EventRegistration $registration): void
    {
        $registration->loadMissing('event', 'members.participant.user');

        foreach ($registration->members as $member) {
            Mail::to($member->participant->user)->send(new EventRegistrationConfirmedMail($registration, $member->participant));
        }
    }

    private function assertSelfRegistrationAllowed(Participant $leader): void
    {
        if (! $this->registration->registration_enabled || $this->registration->mode() === RegistrationMode::Onspot) {
            throw new DomainRuleException('Online registration is currently closed.');
        }

        if (! $this->schedule->registrationWindowIsOpen()) {
            throw new DomainRuleException('Registration is not open at this time.');
        }

        if ($this->registration->require_fee_before_event_registration
            && $this->registration->registration_fee > 0
            && ! $leader->hasPaidRegistrationFee()) {
            throw new DomainRuleException('Please pay the symposium registration fee before registering for events.');
        }
    }

    /**
     * @param  array<int, string>  $codes
     * @return Collection<int, Participant>
     */
    private function resolveMembers(Participant $leader, array $codes): Collection
    {
        $codes = collect($codes)
            ->map(fn (string $code): string => strtoupper(trim($code)))
            ->filter()
            ->unique()
            ->values();

        if ($codes->contains(strtoupper((string) $leader->code))) {
            throw new DomainRuleException('You are already part of the team; add only your teammates.');
        }

        $members = Participant::query()
            ->with('user')
            ->whereIn('code', $codes)
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->whereNotNull('email_verified_at'))
            ->get();

        $missing = collect(array_diff($codes->all(), $members->pluck('code')->map(fn (mixed $c): string => strtoupper(FormData::textOf($c)))->all()));

        if ($missing->isNotEmpty()) {
            throw new DomainRuleException('No verified participant found with ID: '.$missing->implode(', '));
        }

        return $members->values();
    }

    private function assertTeamSize(Event $event, int $size): void
    {
        if (! $event->is_team && $size > 1) {
            throw new DomainRuleException('This is an individual event.');
        }

        if ($size < $event->min_team_size || $size > $event->max_team_size) {
            throw new DomainRuleException("Team size must be between {$event->min_team_size} and {$event->max_team_size}.");
        }
    }

    /**
     * @param  Collection<int, Participant>  $participants
     */
    private function assertNoneRegistered(Event $event, Collection $participants): void
    {
        $taken = RegistrationMember::query()
            ->where('event_id', $event->getKey())
            ->whereIn('participant_id', $participants->map(fn (Participant $p) => $p->getKey())->all())
            ->with('participant')
            ->get();

        if ($taken->isNotEmpty()) {
            throw new DomainRuleException('Already registered for this event: '.$taken->pluck('participant.code')->implode(', '));
        }
    }

    /**
     * @param  Collection<int, Participant>  $participants
     */
    private function assertEventLimit(Collection $participants): void
    {
        $limit = $this->registration->max_events_per_participant;

        if ($limit === null) {
            return;
        }

        $over = RegistrationMember::query()
            ->whereIn('participant_id', $participants->map(fn (Participant $p) => $p->getKey())->all())
            ->selectRaw('participant_id, count(*) as aggregate')
            ->groupBy('participant_id')
            ->havingRaw('count(*) >= ?', [$limit])
            ->pluck('participant_id');

        if ($over->isNotEmpty()) {
            throw new DomainRuleException("Each participant can register for at most {$limit} events.");
        }
    }

    private function assertEditable(EventRegistration $registration): void
    {
        if ($registration->event->hasStarted()) {
            throw new DomainRuleException('The event has already started.');
        }

        if ($registration->payments()->where('status', PaymentStatus::Paid)->exists()) {
            throw new DomainRuleException('This registration has been paid for. Please contact the organisers to make changes.');
        }
    }
}
