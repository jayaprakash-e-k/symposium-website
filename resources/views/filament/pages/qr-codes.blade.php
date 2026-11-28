<x-filament-panels::page>
    @unless ($this->selfRegistrationEnabled)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-warning-50 p-4 text-sm text-warning-800 ring-1 ring-warning-600/20 dark:bg-warning-500/10 dark:text-warning-300">
            <span class="flex items-center gap-2">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5" />
                On-spot self-registration is switched off. Scanning these codes will show a "registration closed" message.
            </span>
            @can('settings.registration')
                <x-filament::link :href="\App\Filament\Pages\Settings\ManageRegistration::getUrl()" icon="heroicon-m-arrow-right" icon-position="after">Registration settings</x-filament::link>
            @endcan
        </div>
    @endunless

    <x-filament::section icon="heroicon-o-building-office-2" heading="Venue registration" description="One code for the help desk and entrance. Students choose their events after registering.">
        <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-start">
            <div class="shrink-0 rounded-2xl bg-white p-3 ring-1 ring-zinc-200 dark:ring-white/10 [&_svg]:h-52 [&_svg]:w-52">
                {!! $this->previewSvg($this->venueUrl()) !!}
            </div>
            <div class="min-w-0 space-y-4">
                <p class="break-all font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ $this->venueUrl() }}</p>
                <div class="flex flex-wrap gap-2">
                    <x-filament::button wire:click="download('poster')" icon="heroicon-o-document-arrow-down">A4 poster (PDF)</x-filament::button>
                    <x-filament::button wire:click="download('png')" color="gray" icon="heroicon-o-photo">PNG</x-filament::button>
                    <x-filament::button wire:click="download('svg')" color="gray" icon="heroicon-o-code-bracket">SVG</x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section icon="heroicon-o-calendar-days" heading="Per-event codes" description="Place at each event venue: the event is pre-selected after registration.">
        @forelse ($this->events as $event)
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-100 py-3 last:border-0 dark:border-white/5" wire:key="event-qr-{{ $event->id }}">
                <div class="flex min-w-0 items-center gap-4">
                    <div class="shrink-0 rounded-lg bg-white p-1 ring-1 ring-zinc-200 dark:ring-white/10 [&_svg]:h-14 [&_svg]:w-14">
                        {!! $this->previewSvg($this->eventUrl($event)) !!}
                    </div>
                    <div class="min-w-0">
                        <p class="font-medium text-zinc-950 dark:text-white">{{ $event->name }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $event->starts_at?->format('D j M, g:i A') ?? 'Date to be announced' }}@if ($event->venue) · {{ $event->venue }}@endif
                            @unless ($event->acceptsRegistrations()) · <span class="text-warning-600">registrations closed</span>@endunless
                        </p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <x-filament::button size="sm" wire:click="download('poster', {{ $event->id }})" icon="heroicon-o-document-arrow-down">Poster</x-filament::button>
                    <x-filament::button size="sm" color="gray" wire:click="download('png', {{ $event->id }})">PNG</x-filament::button>
                    <x-filament::button size="sm" color="gray" wire:click="download('svg', {{ $event->id }})">SVG</x-filament::button>
                </div>
            </div>
        @empty
            <p class="text-sm text-zinc-500 dark:text-zinc-400">No events available to you yet.</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
