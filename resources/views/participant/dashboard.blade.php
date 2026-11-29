@php use App\Support\Money; @endphp
<x-layouts.app :title="__('Dashboard')">
    <x-page-header :eyebrow="__('Participant') . ' / ' . $participant->code" :title="__('Hello, :name', ['name' => $participant->user->name])" :subtitle="__('Your participant ID is :code. Show it at the registration desk.', ['code' => $participant->code])">
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('events.index') }}" class="btn-ink">{{ __('Register for events') }}</a>
            <a href="{{ route('pass.card') }}" class="btn-line">{{ __('My pass (works offline)') }}</a>
            <a href="{{ route('pass.download') }}" class="btn-line">{{ __('Download participant pass (PDF)') }}</a>
        </div>
    </x-page-header>

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($registrationFeeDue > 0)
                <div class="card border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950">
                    <h2 class="font-semibold">{{ __('Registration fee pending') }}</h2>
                    <p class="mt-1 text-sm">{{ __('The symposium registration fee of :amount is due.', ['amount' => Money::format($registrationFeeDue)]) }}
                        @unless ($onlinePayments) {{ __('Please pay at the registration desk.') }} @endunless
                    </p>
                    @if ($onlinePayments)
                        <form method="POST" action="{{ route('payments.registration-fee') }}" class="mt-4">
                            @csrf
                            <button type="submit" class="btn-primary">{{ __('Pay :amount online', ['amount' => Money::format($registrationFeeDue)]) }}</button>
                        </form>
                    @endif
                </div>
            @endif

            <div class="card">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">{{ __('My events') }}</h2>
                    <a href="{{ route('registrations.index') }}" class="text-sm text-brand hover:underline">{{ __('Manage') }}</a>
                </div>
                @forelse ($memberships as $membership)
                    @php $reg = $membership->registration; @endphp
                    <a href="{{ route('registrations.show', $reg) }}" class="mt-4 flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-4 hover:border-brand dark:border-slate-800">
                        <div>
                            <p class="font-medium">{{ $reg->event->name }}</p>
                            <p class="text-xs text-ink-soft">{{ $reg->event->starts_at?->format('j M, g:i A') }} · {{ $reg->event->venue }}</p>
                        </div>
                        <x-status-badge :status="$reg->status" />
                    </a>
                @empty
                    <p class="mt-4 text-sm text-ink-soft">{{ __('You have not registered for any events yet.') }}</p>
                @endforelse
            </div>
        </div>

        <aside class="space-y-6">
            @php $certificateCount = \App\Models\IssuedCertificate::query()->where('participant_id', $participant->getKey())->valid()->count(); @endphp
            <div class="card text-sm">
                <h2 class="text-lg font-semibold">{{ __('Certificates') }}</h2>
                <p class="mt-1 text-ink-soft">{{ trans_choice('{0} None issued yet.|{1} :count certificate ready to download.|[2,*] :count certificates ready to download.', $certificateCount) }}</p>
                <a href="{{ route('participant.certificates') }}" class="btn-line mt-4">{{ __('My certificates') }}</a>
            </div>
            <div class="card text-sm">
                <h2 class="text-lg font-semibold">{{ __('Important dates') }}</h2>
                <dl class="mt-3 space-y-2">
                    @foreach ([
                        __('Registration closes') => $schedule->registration_closes_at,
                        __('Paper submission deadline') => $schedule->paper_submission_deadline,
                        __('Symposium') => $symposium->starts_at,
                    ] as $label => $date)
                        @if ($date)
                            <div class="flex justify-between gap-4"><dt class="text-ink-soft">{{ $label }}</dt><dd class="text-right font-medium">{{ $date->format('j M Y, g:i A') }}</dd></div>
                        @endif
                    @endforeach
                </dl>
            </div>
            @if ($registration->guidelines)
                <div class="card text-sm">
                    <h2 class="text-lg font-semibold">{{ __('Guidelines') }}</h2>
                    <div class="prose prose-sm mt-2 max-w-none text-ink-soft dark:text-slate-300">{!! \Illuminate\Support\Str::markdown($registration->guidelines, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}</div>
                    @if ($doc = \App\Support\Branding::url($registration->guidelines_document))
                        <a href="{{ $doc }}" class="btn-secondary mt-4" target="_blank" rel="noopener">{{ __('Download guidelines') }}</a>
                    @endif
                </div>
            @endif
        </aside>
    </div>
</x-layouts.app>
