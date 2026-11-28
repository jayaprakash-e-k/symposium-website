<?php

namespace App\Services\Reports;

use App\Enums\FeeMode;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Settings\RegistrationSettings;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Collections, revenue per event, outstanding dues and failed payments.
 *
 * Scoped staff see event-fee payments for their events plus registration fees paid by
 * participants registered for their events.
 */
class FinancialReport extends Report
{
    public const DUES_LIST_LIMIT = 200;

    public function __construct(private RegistrationSettings $registration) {}

    public function title(): string
    {
        return __('Financial');
    }

    public function description(): string
    {
        return __('Collections by day, method and purpose; revenue per event; outstanding dues and failed payments.');
    }

    public function build(ReportScope $scope): array
    {
        $paid = fn (): Builder => $this->payments($scope)->where('payments.status', PaymentStatus::Paid->value)->tap(fn (Builder $q) => $scope->onDates($q, 'payments.paid_at'));

        $totals = $paid()->selectRaw('COUNT(*) as count, COALESCE(SUM(amount), 0) as amount')->first();
        $collected = self::toInt($totals->amount ?? 0);
        $collectedCount = self::toInt($totals->count ?? 0);
        $byMethod = $paid()->selectRaw('method, COUNT(*) as count, COALESCE(SUM(amount), 0) as amount')->groupBy('method')->get();
        $byPurpose = $paid()->selectRaw('purpose, COUNT(*) as count, COALESCE(SUM(amount), 0) as amount')->groupBy('purpose')->get();
        $byDay = $paid()->selectRaw('DATE(paid_at) as day, COALESCE(SUM(amount), 0) as amount')->groupBy('day')->orderBy('day')->pluck('amount', 'day');

        $perEvent = $paid()
            ->where('payments.payable_type', (new EventRegistration)->getMorphClass())
            ->join('event_registrations', 'event_registrations.id', '=', 'payments.payable_id')
            ->join('events', 'events.id', '=', 'event_registrations.event_id')
            ->selectRaw('events.name as event, COUNT(*) as count, COALESCE(SUM(payments.amount), 0) as amount')
            ->groupBy('events.id', 'events.name')
            ->orderByDesc('amount')
            ->get();

        $failed = $scope->onDates($this->payments($scope)->where('payments.status', PaymentStatus::Failed->value), 'payments.created_at')->count();

        // Outstanding registration fees: participants in scope who have not paid.
        $fee = $this->registration->registration_fee;
        $unpaidParticipants = $fee > 0
            ? $scope->onParticipants(Participant::query()->whereNull('fee_paid_at'), 'participants.id')
                ->tap(fn ($q) => $scope->onDates($q, 'participants.created_at'))
                ->with('user:id,name,email,phone')
                ->orderBy('participants.created_at')
                ->limit(self::DUES_LIST_LIMIT + 1)
                ->get()
            : collect();
        $unpaidCount = $fee > 0
            ? $scope->onParticipants(DB::table('participants')->whereNull('fee_paid_at'))->tap(fn ($q) => $scope->onDates($q, 'participants.created_at'))->count()
            : 0;

        // Pending event payments (amount due computed from the fee mode and team size).
        $pending = $scope->onEvents(EventRegistration::query()->where('status', RegistrationStatus::PendingPayment->value), 'event_registrations.event_id')
            ->tap(fn ($q) => $scope->onDates($q, 'event_registrations.created_at'))
            ->with(['event:id,name,fee,fee_mode', 'leader.user:id,name,email,phone'])
            ->withCount('members')
            ->get();
        $pendingDue = $pending->sum(fn (EventRegistration $r) => $r->event->fee_mode === FeeMode::PerMember ? $r->event->fee * $r->members_count : $r->event->fee);

        $methodRows = $byMethod->map(fn ($r) => [PaymentMethod::tryFrom($r->method)?->getLabel() ?? $r->method, self::toInt($r->count), Money::format(self::toInt($r->amount))]);
        $purposeRows = $byPurpose->map(fn ($r) => [PaymentPurpose::tryFrom($r->purpose)?->getLabel() ?? $r->purpose, self::toInt($r->count), Money::format(self::toInt($r->amount))]);
        $online = self::toInt($byMethod->firstWhere('method', PaymentMethod::Razorpay->value)?->amount);
        $onspot = self::toInt($byMethod->firstWhere('method', PaymentMethod::Onspot->value)?->amount);

        return [
            'stats' => [
                $this->stat(__('Collected'), Money::format($collected), __(':n payments', ['n' => number_format($collectedCount)])),
                $this->stat(__('Online / on-spot'), Money::format($online).' / '.Money::format($onspot)),
                $this->stat(__('Outstanding'), Money::format($unpaidCount * $fee + $pendingDue), __(':a registration · :b event fees', ['a' => number_format($unpaidCount), 'b' => number_format($pending->count())])),
                $this->stat(__('Failed payments'), $failed),
            ],
            'charts' => [
                $this->chart(__('Collections per day'), 'line', self::dayLabels($byDay->keys()), [__('Collected') => array_map(fn (int|float $v): float => round($v / 100, 2), self::numbers($byDay->values()))], money: true),
                $this->chart(__('Revenue per event'), 'bar', self::labels($perEvent->pluck('event')), [__('Collected') => array_map(fn (int|float $v): float => round($v / 100, 2), self::numbers($perEvent->pluck('amount')))], money: true),
            ],
            'tables' => [
                $this->table(__('By payment method'), [__('Method'), __('Payments'), __('Amount')], $methodRows),
                $this->table(__('By purpose'), [__('Purpose'), __('Payments'), __('Amount')], $purposeRows),
                $this->table(__('Revenue per event'), [__('Event'), __('Payments'), __('Amount')], $perEvent->map(fn ($r) => [$r->event, self::toInt($r->count), Money::format(self::toInt($r->amount))])),
                $this->table(__('Collections per day'), [__('Day'), __('Amount')], $byDay->map(fn ($v, $d) => [CarbonImmutable::parse($d)->format('d M Y'), Money::format(self::toInt($v))])->reverse()->values()),
                $this->table(
                    __('Unpaid registration fees (:n)', ['n' => number_format($unpaidCount)]),
                    [__('ID'), __('Name'), __('College'), __('Mobile'), __('Email'), __('Due')],
                    $unpaidParticipants->take(self::DUES_LIST_LIMIT)->map(fn (Participant $p) => [$p->code, $p->user->name, $p->college, $p->user->phone, $p->user->email, Money::format($fee)]),
                    $fee > 0 ? __('Everyone in this scope has paid.') : __('No registration fee is configured.'),
                ),
                $this->table(
                    __('Pending event payments (:n)', ['n' => number_format($pending->count())]),
                    [__('Event'), __('Team leader'), __('Mobile'), __('Members'), __('Due')],
                    $pending->map(fn (EventRegistration $r) => [$r->event->name, $r->leader->user->name, $r->leader->user->phone, $r->members_count, Money::format($r->event->fee_mode === FeeMode::PerMember ? $r->event->fee * $r->members_count : $r->event->fee)]),
                ),
            ],
        ];
    }

    /**
     * Payments visible in this scope.
     */
    private function payments(ReportScope $scope): Builder
    {
        $query = DB::table('payments');
        $ids = $scope->eventIds();

        if ($ids === null) {
            return $query;
        }

        $registrationMorph = (new EventRegistration)->getMorphClass();
        $participantMorph = (new Participant)->getMorphClass();

        return $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->where('payments.payable_type', $registrationMorph)
                ->whereIn('payments.payable_id', fn (Builder $s) => $s->select('id')->from('event_registrations')->whereIn('event_id', $ids)))
            ->orWhere(fn (Builder $q) => $q->where('payments.payable_type', $participantMorph)
                ->whereIn('payments.payable_id', fn (Builder $s) => $s->select('participant_id')->from('registration_members')->whereIn('event_id', $ids))));
    }
}
