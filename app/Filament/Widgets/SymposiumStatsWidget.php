<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class SymposiumStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('dashboard.view');
    }

    protected function getStats(): array
    {
        /** @var User $user */
        $user = auth()->user();
        $ids = $user->managedEventIds();

        $participants = Participant::query()
            ->when($ids, fn (Builder $q, Collection $ids) => $q->whereHas('memberships', fn (Builder $m) => $m->whereIn('event_id', $ids->all())));

        $registrations = EventRegistration::query()
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->when($ids, fn (Builder $q, Collection $ids) => $q->whereIn('event_id', $ids->all()));

        $participantTrend = $this->dailyCounts(clone $participants);
        $registrationTrend = $this->dailyCounts(clone $registrations);
        $verified = (clone $participants)->whereHas('user', fn (Builder $u) => $u->whereNotNull('email_verified_at'))->count();

        $stats = [
            Stat::make('Participants', number_format((clone $participants)->count()))
                ->description($this->trendText($participantTrend, 'joined').' · '.number_format($verified).' verified')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart($participantTrend)
                ->color('primary'),
            Stat::make('Colleges', number_format((clone $participants)->distinct()->count('college')))
                ->description('Represented so far')
                ->descriptionIcon('heroicon-m-building-library')
                ->color('gray'),
            Stat::make($ids === null ? 'Registrations' : 'Registrations (your events)', number_format((clone $registrations)->count()))
                ->description($this->trendText($registrationTrend, 'new'))
                ->descriptionIcon('heroicon-m-ticket')
                ->chart($registrationTrend)
                ->color('info'),
        ];

        if ($user->can('dashboard.view_revenue')) {
            $paid = Payment::query()->where('status', PaymentStatus::Paid)->managedBy($user);
            $revenueTrend = $this->dailySums(clone $paid);

            $stats[] = Stat::make('Fees collected', Money::format((int) (clone $paid)->sum('amount')))
                ->description(number_format((clone $paid)->count()).' payments')
                ->descriptionIcon('heroicon-m-banknotes')
                ->chart($revenueTrend)
                ->color('success');
        }

        return $stats;
    }

    /**
     * Rows created per day for the last 14 days.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return list<float>
     */
    private function dailyCounts(Builder $query): array
    {
        $from = CarbonImmutable::today()->subDays(13);
        $rows = $query->where($query->getModel()->qualifyColumn('created_at'), '>=', $from)
            ->toBase()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as aggregate')
            ->groupBy('day')
            ->pluck('aggregate', 'day');

        return $this->series($from, self::aggregates($rows->all()));
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return list<float>
     */
    private function dailySums(Builder $query): array
    {
        $from = CarbonImmutable::today()->subDays(13);
        $rows = $query->where('paid_at', '>=', $from)
            ->toBase()
            ->selectRaw('DATE(paid_at) as day, SUM(amount) as aggregate')
            ->groupBy('day')
            ->pluck('aggregate', 'day');

        return $this->series($from, self::aggregates($rows->all()));
    }

    /**
     * @param  array<string, int|string>  $values  aggregates as returned by the database
     * @return list<float>
     */
    private function series(CarbonImmutable $from, array $values): array
    {
        return array_values(collect(range(0, 13))
            ->map(fn (int $offset): float => (float) ($values[$from->addDays($offset)->toDateString()] ?? 0))
            ->all());
    }

    /**
     * @param  list<float>  $series
     */
    private function trendText(array $series, string $verb): string
    {
        $lastWeek = array_sum(array_slice($series, 7));

        return number_format($lastWeek).' '.$verb.' in the last 7 days';
    }

    /**
     * Per-day aggregates keyed by date (drivers return the values as ints or numeric strings).
     *
     * @param  array<array-key, mixed>  $rows
     * @return array<string, int|string>
     */
    private static function aggregates(array $rows): array
    {
        $values = [];

        foreach ($rows as $day => $value) {
            if (is_int($value) || is_string($value)) {
                $values[(string) $day] = $value;
            }
        }

        return $values;
    }
}
