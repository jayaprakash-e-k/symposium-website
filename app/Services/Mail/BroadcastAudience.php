<?php

namespace App\Services\Mail;

use App\Models\Event;
use App\Models\User;
use App\Settings\SymposiumSettings;
use App\Support\FormData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Resolves who receives an announcement. Scoped staff (without events.manage_all) can only
 * reach participants registered for the events they manage, whatever audience they pick.
 */
class BroadcastAudience
{
    public const ALL = 'all';

    public const VERIFIED = 'verified';

    public const FEE_UNPAID = 'fee_unpaid';

    public const EVENTS = 'events';

    public const DEPARTMENTS = 'departments';

    public const CHECKED_IN = 'checked_in';

    public const LEADERS = 'leaders';

    public const STAFF = 'staff';

    /**
     * Audience options the author may choose.
     *
     * @return array<string, string>
     */
    public function options(User $author): array
    {
        $options = [
            self::ALL => 'All participants',
            self::VERIFIED => 'Participants with a verified email',
            self::FEE_UNPAID => 'Participants who have not paid the registration fee',
            self::EVENTS => 'Participants registered for selected events',
            self::LEADERS => 'Team leaders (optionally of selected events)',
            self::CHECKED_IN => 'Participants checked in at the venue',
        ];

        if (app(SymposiumSettings::class)->multi_department) {
            $options[self::DEPARTMENTS] = 'Participants of selected departments';
        }

        if ($author->canManageAllEvents()) {
            $options[self::STAFF] = 'Staff with selected roles';
        }

        return $options;
    }

    /**
     * Events the author may target.
     *
     * @return array<int, string>
     */
    public function eventOptions(User $author): array
    {
        $ids = $author->managedEventIds();

        return Event::query()
            ->when($ids !== null, fn (Builder $q) => $q->whereIn('id', $ids))
            ->ordered()
            ->get(['id', 'name'])
            ->mapWithKeys(fn (Event $event): array => [$event->id => $event->name])
            ->all();
    }

    /**
     * The audience form state (or stored JSON) in the shape query() expects.
     *
     * @return array{type: string, events: list<int>, departments: list<int>, roles: list<string>}
     */
    public static function normalise(mixed $audience): array
    {
        $input = FormData::from($audience);

        return [
            'type' => $input->string('type'),
            'events' => $input->ints('events'),
            'departments' => $input->ints('departments'),
            'roles' => $input->strings('roles'),
        ];
    }

    /**
     * @param  array{type?: string, events?: array<int, int|string>, departments?: array<int, int|string>, roles?: array<int, string>}  $audience
     * @return Builder<User>
     */
    public function query(array $audience, User $author): Builder
    {
        $type = $audience['type'] ?? self::ALL;

        if (! array_key_exists($type, $this->options($author))) {
            return User::query()->whereRaw('1 = 0');
        }

        $query = User::query()->where('is_active', true);

        if ($type === self::STAFF) {
            return $query
                ->whereDoesntHave('participant')
                ->whereHas('roles', fn (Builder $q) => $q->whereIn('name', array_values($audience['roles'] ?? [])))
                ->orderBy('id');
        }

        $scope = $author->managedEventIds();
        $events = $this->selectedEvents($audience['events'] ?? [], $scope);

        $query->whereHas('participant', function (Builder $participant) use ($type, $audience, $scope, $events): void {
            if ($scope !== null) {
                $participant->whereHas('memberships', fn (Builder $m) => $m->whereIn('event_id', $scope));
            }

            match ($type) {
                self::VERIFIED => null,
                self::FEE_UNPAID => $participant->whereNull('fee_paid_at'),
                self::CHECKED_IN => $participant->whereNotNull('checked_in_at'),
                self::EVENTS => $participant->whereHas('memberships', fn (Builder $m) => $m->whereIn('event_id', $events)),
                self::DEPARTMENTS => $participant->whereHas('memberships.event', fn (Builder $e) => $e
                    ->whereIn('department_id', array_map('intval', $audience['departments'] ?? []))
                    ->when($scope !== null, fn (Builder $q) => $q->whereIn('events.id', $scope))),
                self::LEADERS => $participant->whereHas('ledRegistrations', fn (Builder $r) => $r
                    ->when($events !== [] || $scope !== null, fn (Builder $q) => $q->whereIn('event_id', $events !== [] ? $events : $scope))),
                default => null,
            };
        });

        if ($type === self::VERIFIED) {
            $query->whereNotNull('email_verified_at');
        }

        return $query->orderBy('id');
    }

    /**
     * Personalisation values for one recipient.
     *
     * @return array<string, string|null>
     */
    public function valuesFor(User $user, TemplateMailer $mailer): array
    {
        $participant = $user->participant;

        return [
            ...$mailer->commonValues($user->name, $user->email),
            'participant.code' => $participant?->code,
            'participant.college' => $participant?->college,
            'participant.department' => $participant?->department,
            'participant.events' => $participant?->events->pluck('name')->implode(', '),
        ];
    }

    /**
     * @param  array<int, int|string>  $selected
     * @param  Collection<int, int>|null  $scope
     * @return list<int>
     */
    private function selectedEvents(array $selected, ?Collection $scope): array
    {
        $ids = array_map('intval', array_values($selected));

        return $scope === null ? $ids : array_values(array_intersect($ids, $scope->all()));
    }
}
