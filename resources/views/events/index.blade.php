<x-layouts.app :title="__('Events')">
    <x-page-header :eyebrow="$symposium->fullName()" :title="__('Events')" :subtitle="__('Technical and non-technical events at :name.', ['name' => $symposium->fullName()])" />

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <nav class="flex flex-wrap gap-2" aria-label="{{ __('Filter events') }}">
            <a href="{{ route('events.index') }}" @class(['btn-secondary', '!bg-ink !text-paper' => $category === null])>{{ __('All') }}</a>
            @foreach (\App\Enums\EventCategory::cases() as $option)
                <a href="{{ route('events.index', ['category' => $option->value]) }}" @class(['btn-secondary', '!bg-ink !text-paper' => $category === $option])>{{ $option->getLabel() }}</a>
            @endforeach
        </nav>

        @if ($events->isEmpty())
            <p class="mt-10 text-center text-ink-soft">{{ __('Events will be announced soon.') }}</p>
        @else
            <h2 class="sr-only">{{ __('All events') }}</h2>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($events as $event)
                    @include('events.partials.card', ['event' => $event])
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
