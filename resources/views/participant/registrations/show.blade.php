@php use App\Support\Money; $isLeader = $registration->isLedBy($participant); $locked = $registration->event->hasStarted(); @endphp
<x-layouts.app :title="$registration->event->name">
    <x-page-header :title="$registration->event->name" :subtitle="$registration->event->starts_at?->format('l, j M Y · g:i A').' · '.$registration->event->venue">
        <div class="mt-4"><x-status-badge :status="$registration->status" /></div>
    </x-page-header>

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card">
                <h2 class="text-lg font-semibold">{{ $registration->event->is_team ? ($registration->team_name ?: __('Your team')) : __('Registration') }}</h2>
                <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($registration->members as $member)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <div>
                                <p class="font-medium">{{ $member->participant->user->name }} @if ($member->participant_id === $registration->leader_id)<span class="badge ms-1 bg-brand/10 text-brand">{{ __('Leader') }}</span>@endif</p>
                                <p class="text-xs text-slate-500">{{ $member->participant->code }} · {{ $member->participant->college }}</p>
                            </div>
                            @if ($isLeader && ! $locked && $member->participant_id !== $registration->leader_id && $registration->members->count() > $registration->event->min_team_size)
                                <form method="POST" action="{{ route('registrations.members.destroy', [$registration, $member]) }}" data-confirm="{{ __('Remove this teammate?') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">{{ __('Remove') }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($isLeader && ! $locked && $registration->event->is_team && $registration->members->count() < $registration->event->max_team_size)
                    <form method="POST" action="{{ route('registrations.members.store', $registration) }}" class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end">
                        @csrf
                        <div class="flex-1"><x-input name="code" :label="__('Add teammate by participant ID')" required maxlength="20" /></div>
                        <button type="submit" class="btn-secondary">{{ __('Add') }}</button>
                    </form>
                @endif
            </section>

            @if ($registration->event->accepts_papers)
                <section class="card">
                    <h2 class="text-lg font-semibold">{{ __('Paper submission') }}</h2>
                    @if ($registration->paperSubmission)
                        <p class="mt-2 text-sm">{{ $registration->paperSubmission->title }}</p>
                        <div class="mt-2"><x-status-badge :status="$registration->paperSubmission->status" /></div>
                    @else
                        <p class="mt-2 text-sm text-slate-500">{{ __('No paper submitted yet.') }}</p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('papers.edit', $registration) }}" class="btn-secondary">{{ $registration->paperSubmission ? __('View / update paper') : __('Submit paper') }}</a>
                        @if ($registration->paperSubmission?->status === \App\Enums\PaperStatus::Selected)
                            <a href="{{ route('papers.selection-letter', $registration->paperSubmission) }}" class="btn-primary">{{ __('Download selection letter') }}</a>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="card text-sm">
                <h2 class="text-lg font-semibold">{{ __('Payment') }}</h2>
                @if ($registration->event->isFree())
                    <p class="mt-2">{{ __('This event is free.') }}</p>
                @elseif ($amountDue === 0)
                    <p class="mt-2 text-emerald-700 dark:text-emerald-400">{{ __('Paid in full.') }}</p>
                @else
                    <p class="mt-2">{{ __('Amount due') }}: <strong>{{ Money::format($amountDue) }}</strong></p>
                    @if ($isLeader && $onlinePayments)
                        <form method="POST" action="{{ route('payments.event-fee', $registration) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="btn-primary w-full">{{ __('Pay online') }}</button>
                        </form>
                    @else
                        <p class="mt-2 text-slate-500">{{ $isLeader ? __('Please pay at the registration desk.') : __('Your team leader pays for the team.') }}</p>
                    @endif
                @endif
            </section>

            @if ($isLeader && ! $locked)
                <form method="POST" action="{{ route('registrations.destroy', $registration) }}" data-confirm="{{ __('Cancel this registration for the whole team?') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger w-full">{{ __('Cancel registration') }}</button>
                </form>
            @endif
        </aside>
    </div>
</x-layouts.app>
