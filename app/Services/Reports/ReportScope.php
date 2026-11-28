<?php

namespace App\Services\Reports;

use App\Enums\EventCategory;
use App\Models\Event;
use App\Models\User;
use App\Support\FormData;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Who is looking and which slice they asked for. Every report query goes through here, so
 * staff limited to their events (no events.manage_all) never see other events' numbers.
 */
class ReportScope
{
    public readonly ?CarbonImmutable $from;

    public readonly ?CarbonImmutable $until;

    public readonly ?int $departmentId;

    public readonly ?int $eventId;

    public readonly ?EventCategory $category;

    /** @var list<int>|null */
    private ?array $eventIdsCache = null;

    private bool $resolved = false;

    /**
     * @param  array{from?: mixed, until?: mixed, department?: mixed, event?: mixed, category?: mixed}  $filters
     */
    public function __construct(public readonly ?User $user, array $filters = [])
    {
        $input = FormData::from($filters);
        $this->from = self::date($input->get('from'))?->startOfDay();
        $this->until = self::date($input->get('until'))?->endOfDay();
        $this->departmentId = $input->nullableInt('department');
        $this->eventId = $input->nullableInt('event');
        $this->category = EventCategory::tryFrom($input->string('category'));
    }

    /**
     * Events visible in this report (staff scope + department/event/category filters).
     *
     * @return Builder<Event>
     */
    public function events(): Builder
    {
        $managed = $this->user?->managedEventIds();

        return Event::query()
            ->when($managed, fn (Builder $q, Collection $managed) => $q->whereIn('events.id', $managed->all()))
            ->when($this->departmentId, fn (Builder $q, int $id) => $q->where('events.department_id', $id))
            ->when($this->eventId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->when($this->category, fn (Builder $q, EventCategory $c) => $q->where('events.category', $c->value));
    }

    /**
     * Event ids to restrict by, or null when the viewer sees everything unfiltered.
     *
     * @return list<int>|null
     */
    public function eventIds(): ?array
    {
        if (! $this->resolved) {
            $restricted = $this->user?->managedEventIds() !== null || $this->departmentId || $this->eventId || $this->category;
            $this->eventIdsCache = $restricted ? array_values($this->events()->pluck('events.id')->map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->all()) : null;
            $this->resolved = true;
        }

        return $this->eventIdsCache;
    }

    public function isRestricted(): bool
    {
        return $this->eventIds() !== null;
    }

    /**
     * Restrict a query to the in-scope events through the given event_id column.
     *
     * @template T of Builder|QueryBuilder
     *
     * @param  T  $query
     * @return T
     */
    public function onEvents(Builder|QueryBuilder $query, string $column = 'event_id'): Builder|QueryBuilder
    {
        $ids = $this->eventIds();

        if ($ids !== null) {
            $query->whereIn($column, $ids);
        }

        return $query;
    }

    /**
     * Restrict a participants query to people registered for an in-scope event.
     *
     * @template T of Builder|QueryBuilder
     *
     * @param  T  $query
     * @return T
     */
    public function onParticipants(Builder|QueryBuilder $query, string $column = 'participants.id'): Builder|QueryBuilder
    {
        $ids = $this->eventIds();

        if ($ids !== null) {
            $query->whereIn($column, fn (QueryBuilder $sub) => $sub->select('participant_id')->from('registration_members')->whereIn('event_id', $ids));
        }

        return $query;
    }

    /**
     * Apply the date range to a timestamp column.
     *
     * @template T of Builder|QueryBuilder
     *
     * @param  T  $query
     * @return T
     */
    public function onDates(Builder|QueryBuilder $query, string $column): Builder|QueryBuilder
    {
        if ($this->from !== null) {
            $query->where($column, '>=', $this->from);
        }

        if ($this->until !== null) {
            $query->where($column, '<=', $this->until);
        }

        return $query;
    }

    public function describe(): string
    {
        $parts = [];

        if ($this->from || $this->until) {
            $parts[] = ($this->from?->format('d M Y') ?? '…').' – '.($this->until?->format('d M Y') ?? __('today'));
        }

        if ($this->user?->managedEventIds() !== null) {
            $parts[] = __('your events only');
        }

        return $parts === [] ? __('All time, all events') : implode(' · ', $parts);
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (blank($value)) {
            return null;
        }

        try {
            return is_string($value) || $value instanceof \DateTimeInterface ? CarbonImmutable::parse($value) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
