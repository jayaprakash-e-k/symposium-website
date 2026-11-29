<x-layouts.app :title="__('My pass')" :noindex="true">
    <div class="px-4 py-8 sm:px-6 sm:py-12">
        <article class="mx-auto max-w-md overflow-hidden rounded-3xl border border-rule bg-paper shadow-sm" aria-labelledby="pass-name">
            <header class="bg-ink px-6 py-5 text-paper">
                <p class="font-mono text-[11px] tracking-[0.2em] uppercase opacity-80">{{ $symposium->fullName() }}</p>
                <p class="mt-1 text-sm opacity-90">{{ $branding->college_name }}</p>
            </header>

            <div class="px-6 pt-6">
                <p class="eyebrow">{{ __('Participant pass') }}</p>
                <h1 id="pass-name" class="mt-2 font-display text-3xl leading-tight font-bold">{{ $participant->user->name }}</h1>
                <p class="mt-1 text-sm text-ink-soft">{{ $participant->college }}</p>
                <p class="mt-1 text-sm text-ink-soft">{{ $participant->department }} · {{ $participant->degree }} {{ $participant->year_of_study }}</p>

                <p class="mt-5 text-xs text-ink-soft">{{ __('Participant ID') }}</p>
                <p class="font-mono text-4xl font-bold tracking-wider text-brand">{{ $participant->code }}</p>
            </div>

            <figure class="mx-6 mt-6 rounded-2xl bg-white p-4" aria-label="{{ __('Check-in QR code for :code', ['code' => $participant->code]) }}">
                <div class="mx-auto aspect-square w-full max-w-[18rem] [&>svg]:h-full [&>svg]:w-full" role="img" aria-label="{{ __('QR code') }}">{!! $qr !!}</div>
                <figcaption class="mt-3 text-center font-mono text-[11px] tracking-[0.2em] text-zinc-700 uppercase">{{ __('Show this at check-in') }}</figcaption>
            </figure>

            <section class="px-6 pt-6" aria-labelledby="pass-events">
                <h2 id="pass-events" class="eyebrow">{{ __('Your events') }}</h2>
                @if ($events->isEmpty())
                    <p class="mt-3 text-sm text-ink-soft">{{ __('You have not registered for any event yet.') }}</p>
                @else
                    <ul class="mt-3 divide-y divide-rule border-y border-rule">
                        @foreach ($events as $event)
                            <li class="py-3">
                                <p class="font-semibold">{{ $event->name }}</p>
                                <p class="text-sm text-ink-soft">
                                    {{ $event->starts_at?->timezone(config('app.timezone'))->format('D d M, g:i A') ?? __('Time to be announced') }}@if ($event->venue) · {{ $event->venue }}@endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <footer class="space-y-4 px-6 py-6">
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('pass.download') }}" class="btn-line">{{ __('Download PDF') }}</a>
                    <button type="button" class="btn-ink hidden" data-install-app>{{ __('Install the app') }}</button>
                </div>
                <p class="text-xs text-ink-soft">{{ __('This page also works offline once you have opened it. Add it to your home screen for quick access at the venue.') }}</p>
                <p class="text-xs text-ink-soft">{{ __('Last updated :time', ['time' => $generatedAt->timezone(config('app.timezone'))->format('d M Y, g:i A')]) }}</p>
            </footer>
        </article>
    </div>
</x-layouts.app>
