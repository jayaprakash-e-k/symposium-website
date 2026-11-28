<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
        {{-- Scanner + manual entry --}}
        <div class="space-y-6">
            <x-filament::section icon="heroicon-o-camera" heading="Scan a pass" description="Point the camera at the QR code on the participant pass.">
                <div
                    x-data="{
                        supported: 'BarcodeDetector' in window && !! navigator.mediaDevices?.getUserMedia,
                        running: false,
                        error: null,
                        stream: null,
                        last: null,
                        timer: null,
                        async start() {
                            this.error = null;
                            try {
                                const detector = new BarcodeDetector({ formats: ['qr_code'] });
                                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
                                this.$refs.video.srcObject = this.stream;
                                await this.$refs.video.play();
                                this.running = true;
                                this.timer = setInterval(async () => {
                                    if (! this.running || this.$refs.video.readyState < 2) return;
                                    const codes = await detector.detect(this.$refs.video).catch(() => []);
                                    const value = codes[0]?.rawValue;
                                    if (value && value !== this.last) {
                                        this.last = value;
                                        $wire.lookup(value);
                                        setTimeout(() => (this.last = null), 4000);
                                    }
                                }, 350);
                            } catch (e) {
                                this.error = e?.name === 'NotAllowedError'
                                    ? 'Camera permission was denied. Allow camera access in the browser settings, or type the ID below.'
                                    : 'The camera could not be started on this device. Type the ID below instead.';
                                this.stop();
                            }
                        },
                        stop() {
                            clearInterval(this.timer);
                            this.stream?.getTracks().forEach((t) => t.stop());
                            this.stream = null;
                            this.running = false;
                        },
                    }"
                    x-on:livewire:navigating.window="stop()"
                    class="space-y-4"
                >
                    <div class="relative aspect-square w-full overflow-hidden rounded-xl bg-zinc-950 ring-1 ring-zinc-200 sm:aspect-video dark:ring-white/10">
                        <video x-ref="video" x-show="running" playsinline muted class="h-full w-full object-cover"></video>
                        <div x-show="running" class="pointer-events-none absolute inset-0 flex items-center justify-center">
                            <div class="h-1/2 w-1/2 rounded-2xl border-2 border-white/80 shadow-[0_0_0_9999px_rgba(0,0,0,0.35)]"></div>
                        </div>
                        <div x-show="! running" class="flex h-full flex-col items-center justify-center gap-2 p-6 text-center text-sm text-zinc-400">
                            <x-filament::icon icon="heroicon-o-qr-code" class="h-10 w-10" />
                            <span x-show="supported">Camera is off</span>
                            <span x-show="! supported">In-browser scanning isn't supported here (e.g. Safari / iOS). Use the phone's camera app to open the pass QR, or type the participant ID.</span>
                        </div>
                    </div>

                    <p x-show="error" x-text="error" class="text-sm text-danger-600 dark:text-danger-400"></p>

                    <div x-show="supported" class="flex gap-3">
                        <x-filament::button x-show="! running" x-on:click="start()" icon="heroicon-o-camera" size="lg" class="w-full">Start camera</x-filament::button>
                        <x-filament::button x-show="running" x-on:click="stop()" color="gray" icon="heroicon-o-stop" size="lg" class="w-full">Stop camera</x-filament::button>
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section icon="heroicon-o-hashtag" heading="Enter participant ID">
                <form wire:submit="lookup" class="flex gap-3">
                    <x-filament::input.wrapper class="flex-1">
                        <x-filament::input
                            type="text"
                            wire:model="manualCode"
                            placeholder="e.g. TNV0012"
                            autocomplete="off"
                            autocapitalize="characters"
                            class="font-mono text-lg uppercase tracking-widest"
                        />
                    </x-filament::input.wrapper>
                    <x-filament::button type="submit" size="lg" icon="heroicon-o-magnifying-glass">Find</x-filament::button>
                </form>
            </x-filament::section>

            <x-filament::section icon="heroicon-o-clock" heading="Recent check-ins" :description="$this->checkedInCount.' checked in so far'">
                @forelse ($this->recentCheckIns as $recent)
                    <button type="button" wire:click="lookup('{{ $recent->code }}')" class="flex w-full items-center justify-between gap-3 border-b border-zinc-100 py-2.5 text-left text-sm last:border-0 hover:text-primary-600 dark:border-white/5">
                        <span>
                            <span class="font-medium text-zinc-950 dark:text-white">{{ $recent->user->name }}</span>
                            <span class="ms-1 font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ $recent->code }}</span>
                        </span>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $recent->checked_in_at->diffForHumans() }}</span>
                    </button>
                @empty
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Nobody has been checked in yet.</p>
                @endforelse
            </x-filament::section>
        </div>

        {{-- Participant card --}}
        <div>
            @if ($participant = $this->participant)
                <x-filament::section>
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="font-mono text-sm font-semibold tracking-widest text-primary-600 dark:text-primary-400">{{ $participant->code }}</p>
                            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $participant->user->name }}</h2>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $participant->college }}</p>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $participant->department }} · {{ $participant->degree }} {{ $participant->year_of_study }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @if ($participant->user->email_verified_at)
                                    <x-filament::badge color="success" icon="heroicon-m-check-badge">Email verified</x-filament::badge>
                                @else
                                    <x-filament::badge color="warning" icon="heroicon-m-exclamation-triangle">Email not verified</x-filament::badge>
                                @endif
                                @if ($this->feeDue === 0)
                                    <x-filament::badge color="success" icon="heroicon-m-banknotes">Fee paid</x-filament::badge>
                                @else
                                    <x-filament::badge color="danger" icon="heroicon-m-banknotes">Fee due {{ \App\Support\Money::format($this->feeDue) }}</x-filament::badge>
                                @endif
                            </div>
                        </div>
                        <x-filament::icon-button icon="heroicon-o-x-mark" color="gray" wire:click="clear" label="Clear" />
                    </div>

                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        @if ($participant->checked_in_at)
                            <div class="flex items-center gap-3 rounded-xl bg-success-50 p-4 text-sm text-success-800 ring-1 ring-success-600/20 dark:bg-success-500/10 dark:text-success-300">
                                <x-filament::icon icon="heroicon-o-check-circle" class="h-6 w-6 shrink-0" />
                                <span>Checked in {{ $participant->checked_in_at->format('g:i A, j M') }}@if ($participant->checkedInBy) by {{ $participant->checkedInBy->name }}@endif</span>
                            </div>
                        @else
                            <x-filament::button wire:click="checkIn" size="xl" icon="heroicon-o-check-circle" class="w-full">Check in now</x-filament::button>
                        @endif

                        @if ($this->feeDue > 0 && auth()->user()->can('payments.record'))
                            <x-filament::button
                                wire:click="recordFee"
                                wire:confirm="Record {{ \App\Support\Money::format($this->feeDue) }} collected on the spot from {{ $participant->user->name }}?"
                                size="xl"
                                color="gray"
                                icon="heroicon-o-banknotes"
                                class="w-full"
                            >Collect fee {{ \App\Support\Money::format($this->feeDue) }}</x-filament::button>
                        @endif
                    </div>
                </x-filament::section>

                <x-filament::section class="mt-6" icon="heroicon-o-ticket" heading="Event attendance" :description="auth()->user()->canManageAllEvents() ? 'All events this participant registered for.' : 'Only events you manage are shown.'">
                    @forelse ($this->memberships as $member)
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 py-3 last:border-0 dark:border-white/5" wire:key="member-{{ $member->id }}">
                            <div>
                                <p class="font-medium text-zinc-950 dark:text-white">{{ $member->event->name }}</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $member->event->starts_at?->format('D j M, g:i A') }}@if ($member->event->venue) · {{ $member->event->venue }}@endif @if ($member->registration->team_name) · Team {{ $member->registration->team_name }}@endif</p>
                            </div>
                            @can('registrations.update')
                                <div class="flex gap-2">
                                    <x-filament::button size="sm" :color="$member->attendance === \App\Enums\Attendance::Present ? 'success' : 'gray'" :outlined="$member->attendance !== \App\Enums\Attendance::Present" wire:click="setAttendance({{ $member->id }}, 'present')" icon="heroicon-m-check">Present</x-filament::button>
                                    <x-filament::button size="sm" :color="$member->attendance === \App\Enums\Attendance::Absent ? 'danger' : 'gray'" :outlined="$member->attendance !== \App\Enums\Attendance::Absent" wire:click="setAttendance({{ $member->id }}, 'absent')" icon="heroicon-m-x-mark">Absent</x-filament::button>
                                </div>
                            @else
                                <x-filament::badge :color="$member->attendance?->getColor() ?? 'gray'">{{ $member->attendance?->getLabel() ?? 'Not marked' }}</x-filament::badge>
                            @endcan
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">No registrations for events you manage.</p>
                    @endforelse

                    @if ($this->registerableEvents->isNotEmpty())
                        <form wire:submit="registerForEvent" class="mt-4 flex flex-col gap-3 border-t border-zinc-100 pt-4 sm:flex-row dark:border-white/5">
                            <x-filament::input.wrapper class="flex-1">
                                <x-filament::input.select wire:model="eventToRegister" required>
                                    <option value="">Register for another event…</option>
                                    @foreach ($this->registerableEvents as $event)
                                        <option value="{{ $event->id }}">{{ $event->name }}{{ $event->is_team ? ' (team event)' : '' }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                            <x-filament::button type="submit" icon="heroicon-o-plus" color="gray">Register</x-filament::button>
                        </form>
                        <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Registers this participant individually. Teams can add members from Registrations.</p>
                    @endif
                </x-filament::section>
            @else
                <div class="flex h-full min-h-72 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-white/10">
                    <x-filament::icon icon="heroicon-o-identification" class="h-12 w-12 text-zinc-400" />
                    <p class="text-base font-semibold text-zinc-950 dark:text-white">Ready to check in</p>
                    <p class="max-w-sm text-sm text-zinc-500 dark:text-zinc-400">Scan a pass or enter a participant ID to see their details, fee status and event attendance.</p>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
