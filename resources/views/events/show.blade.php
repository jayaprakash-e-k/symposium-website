@php use App\Support\Money; @endphp
@php $seo = app(\App\Support\Seo::class); @endphp
<x-layouts.app :title="$event->name" :description="\Illuminate\Support\Str::limit($event->description, 150)" :schema="[$seo->event($event), $seo->breadcrumbs([[__('Home'), route('home')], [__('Events'), route('events.index')], [$event->name, route('events.show', $event)]])]">
    <x-page-header :title="$event->name" :eyebrow="$event->category->getLabel().($event->departmentLabel() ? ' / '.$event->departmentLabel() : '')">
        <div class="mt-6 flex flex-wrap gap-2 font-mono text-xs">
            <span class="rounded-full border border-rule px-3 py-1">{{ $event->is_team ? __('Team of :min–:max', ['min' => $event->min_team_size, 'max' => $event->max_team_size]) : __('Individual') }}</span>
            <span class="rounded-full border border-rule px-3 py-1">{{ $event->isFree() ? __('Free') : Money::format($event->fee).' '.($event->fee_mode === \App\Enums\FeeMode::PerMember ? __('per member') : __('per team')) }}</span>
        </div>
    </x-page-header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-3">
        <article class="space-y-8 lg:col-span-2">
            @if ($event->description)
                <section>
                    <h2 class="text-xl font-semibold">{{ __('About the event') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-slate-700 dark:text-slate-300">{{ $event->description }}</p>
                </section>
            @endif
            @if ($event->rules)
                <section>
                    <h2 class="text-xl font-semibold">{{ __('Rules') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-slate-700 dark:text-slate-300">{{ $event->rules }}</p>
                </section>
            @endif
        </article>

        <aside class="space-y-6">
            <div class="card space-y-3 text-sm">
                @if ($event->starts_at)
                    <p><span class="font-semibold">{{ __('When') }}:</span> {{ $event->starts_at->format('l, j M Y · g:i A') }}</p>
                @endif
                @if ($event->venue)
                    <p><span class="font-semibold">{{ __('Where') }}:</span> {{ $event->venue }}</p>
                @endif
                @if ($event->department)
                    <p><span class="font-semibold">{{ __('Department') }}:</span> {{ $event->department }}</p>
                @endif
                @if ($event->coordinators->isNotEmpty())
                    <div>
                        <p class="font-semibold">{{ __('Coordinators') }}</p>
                        <ul class="mt-1 space-y-1">
                            @foreach ($event->coordinators as $coordinator)
                                <li>{{ $coordinator->user->name }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="card">
                @if ($registration)
                    <p class="font-semibold">{{ __('You are registered for this event.') }}</p>
                    <a href="{{ route('registrations.show', $registration) }}" class="btn-primary mt-4 w-full">{{ __('View registration') }}</a>
                @elseif (! $event->acceptsRegistrations())
                    <p class="text-slate-600 dark:text-slate-400">{{ __('Registrations for this event are closed.') }}</p>
                @elseif (! $participant)
                    <p class="text-slate-600 dark:text-slate-400">{{ __('Log in or create an account to register.') }}</p>
                    <a href="{{ route('login') }}" class="btn-primary mt-4 w-full">{{ __('Log in to register') }}</a>
                @else
                    <form method="POST" action="{{ route('events.register', $event) }}" class="space-y-4">
                        @csrf
                        @if ($event->is_team)
                            <x-input name="team_name" :label="__('Team name')" maxlength="80" />
                            @for ($i = 0; $i < $event->max_team_size - 1; $i++)
                                <x-input name="members[{{ $i }}]" :label="__('Teammate :n participant ID', ['n' => $i + 1])" :value="old('members.'.$i)" placeholder="e.g. {{ $participant->code }}" :help="$i === 0 && $event->min_team_size > 1 ? __('At least :n teammates required.', ['n' => $event->min_team_size - 1]) : null" />
                            @endfor
                        @endif
                        @error('event')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="btn-primary w-full">{{ __('Register for this event') }}</button>
                    </form>
                @endif
            </div>
        </aside>
    </div>
</x-layouts.app>
