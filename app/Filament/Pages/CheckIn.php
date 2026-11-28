<?php

namespace App\Filament\Pages;

use App\Enums\Attendance;
use App\Enums\PaymentMethod;
use App\Exceptions\DomainRuleException;
use App\Models\Event;
use App\Models\Participant;
use App\Models\RegistrationMember;
use App\Services\EventRegistrationService;
use App\Services\PaymentService;
use App\Support\CurrentUser;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Venue check-in: scan a participant pass (or type the ID), check them in, mark event attendance,
 * collect the fee and register walk-ins for events. Works on phones.
 *
 * @property-read ?Participant $participant
 * @property-read Collection<int, RegistrationMember> $memberships
 * @property-read Collection<int, Event> $registerableEvents
 * @property-read int $feeDue
 * @property-read Collection<int, Participant> $recentCheckIns
 * @property-read int $checkedInCount
 */
class CheckIn extends Page
{
    protected string $view = 'filament.pages.check-in';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?int $navigationSort = -10;

    protected static ?string $navigationLabel = 'Check-in';

    protected static ?string $title = 'Check-in';

    protected static ?string $slug = 'check-in';

    #[Url(as: 'code', except: '')]
    public string $code = '';

    public string $manualCode = '';

    public ?int $eventToRegister = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('checkin.scan');
    }

    public function mount(): void
    {
        $this->code = $this->normalise($this->code);
        $this->manualCode = $this->code;
    }

    public function getSubheading(): ?string
    {
        return 'Scan a participant pass or type their ID. Any phone camera can also open the pass QR directly.';
    }

    /**
     * Called by the camera scanner and the manual form.
     */
    public function lookup(?string $raw = null): void
    {
        $code = $this->normalise($raw ?? $this->manualCode);
        $this->code = $code;
        $this->manualCode = $code;
        $this->eventToRegister = null;
        unset($this->participant, $this->memberships, $this->registerableEvents);

        if ($code !== '' && $this->participant === null) {
            Notification::make()->title('No participant with ID '.$code)->danger()->send();
        }
    }

    public function clear(): void
    {
        $this->code = '';
        $this->manualCode = '';
        unset($this->participant, $this->memberships, $this->registerableEvents);
    }

    #[Computed]
    public function participant(): ?Participant
    {
        if ($this->code === '') {
            return null;
        }

        return Participant::query()->with(['user', 'checkedInBy'])->where('code', $this->code)->first();
    }

    /**
     * Registrations for events this staff member manages.
     *
     * @return Collection<int, RegistrationMember>
     */
    #[Computed]
    public function memberships(): Collection
    {
        $participant = $this->participant;

        if ($participant === null) {
            return collect();
        }

        $ids = CurrentUser::get()->managedEventIds();

        return $participant->memberships()
            ->with(['event', 'registration'])
            ->when($ids !== null, fn ($q) => $q->whereIn('event_id', $ids))
            ->get()
            ->sortBy(fn (RegistrationMember $m) => $m->event->starts_at)
            ->values();
    }

    /**
     * @return Collection<int, Event>
     */
    #[Computed]
    public function registerableEvents(): Collection
    {
        $participant = $this->participant;

        if ($participant === null || ! CurrentUser::get()->can('registrations.create')) {
            return collect();
        }

        $ids = CurrentUser::get()->managedEventIds();

        return Event::query()
            ->published()
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->whereDoesntHave('members', fn ($q) => $q->where('participant_id', $participant->getKey()))
            ->ordered()
            ->get();
    }

    #[Computed]
    public function feeDue(): int
    {
        return $this->participant === null ? 0 : app(PaymentService::class)->outstanding($this->participant);
    }

    /**
     * @return Collection<int, Participant>
     */
    #[Computed]
    public function recentCheckIns(): Collection
    {
        return Participant::query()
            ->with('user')
            ->whereNotNull('checked_in_at')
            ->latest('checked_in_at')
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function checkedInCount(): int
    {
        return Participant::query()->whereNotNull('checked_in_at')->count();
    }

    public function checkIn(): void
    {
        $this->authorizeScan();
        $participant = $this->participant ?? abort(404);

        if ($participant->checked_in_at !== null) {
            Notification::make()->title($participant->user->name.' was already checked in')->body('At '.$participant->checked_in_at->format('g:i A').' by '.($participant->checkedInBy->name ?? 'staff').'.')->warning()->send();

            return;
        }

        // Atomic: only the first scan wins when two desks scan the same pass.
        $updated = Participant::query()->whereKey($participant->getKey())->whereNull('checked_in_at')
            ->update(['checked_in_at' => now(), 'checked_in_by' => auth()->id()]);

        unset($this->participant, $this->recentCheckIns, $this->checkedInCount);

        Notification::make()
            ->title($updated ? 'Checked in '.$participant->user->name : 'Already checked in')
            ->{$updated ? 'success' : 'warning'}()
            ->send();
    }

    public function setAttendance(int $memberId, string $status): void
    {
        $this->authorizeScan();
        $member = RegistrationMember::query()->with('registration')->findOrFail($memberId);
        $attendance = Attendance::from($status);

        abort_unless($this->participant?->getKey() === $member->participant_id, 404);
        Gate::authorize('update', $member->registration);
        abort_unless(CurrentUser::get()->can('registrations.update'), 403);

        $member->update(['attendance' => $attendance]);
        unset($this->memberships);

        Notification::make()->title('Marked '.$attendance->getLabel())->success()->send();
    }

    public function registerForEvent(EventRegistrationService $registrations): void
    {
        $this->authorizeScan();
        abort_unless(CurrentUser::get()->can('registrations.create'), 403);

        $participant = $this->participant ?? abort(404);
        $event = Event::query()->findOrFail((int) $this->eventToRegister);
        abort_unless(CurrentUser::get()->canManageEvent($event), 403);

        try {
            $registrations->register($participant, $event, byStaff: true);
        } catch (DomainRuleException $e) {
            Notification::make()->title('Could not register')->body($e->getMessage())->danger()->send();

            return;
        }

        $this->eventToRegister = null;
        unset($this->memberships, $this->registerableEvents);

        Notification::make()->title('Registered for '.$event->name)->success()->send();
    }

    public function recordFee(PaymentService $payments): void
    {
        $this->authorizeScan();
        abort_unless(CurrentUser::get()->can('payments.record'), 403);

        $participant = $this->participant ?? abort(404);

        try {
            $payment = $payments->recordManual($participant, CurrentUser::get(), PaymentMethod::Onspot, reference: 'Collected at check-in');
        } catch (DomainRuleException $e) {
            Notification::make()->title($e->getMessage())->warning()->send();

            return;
        }

        unset($this->participant, $this->feeDue);

        Notification::make()->title('Fee of '.$payment->formattedAmount().' recorded')->success()->send();
    }

    private function authorizeScan(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /**
     * Accepts a plain participant ID or the signed check-in URL from a pass QR.
     */
    private function normalise(?string $raw): string
    {
        $raw = trim((string) $raw);

        if (preg_match('#/check-in/([A-Za-z0-9]+)#', $raw, $matches) === 1) {
            $raw = $matches[1];
        }

        return mb_substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $raw) ?? ''), 0, 20);
    }
}
