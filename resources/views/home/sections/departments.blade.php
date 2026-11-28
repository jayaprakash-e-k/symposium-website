@if ($departments->isNotEmpty())
    <section id="departments" class="mx-auto max-w-7xl px-4 py-24 sm:px-8 md:py-32">
        <x-section-heading :number="$number" :eyebrow="__('Departments')" :title="__(':n departments, one stage.', ['n' => $departments->count()])" :lead="__('Every department brings its own line-up. Pick a department to see its events.')" />
        <ul class="mt-14 grid gap-px overflow-hidden rounded-3xl border border-rule bg-rule sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($departments as $i => $department)
                @php $color = \App\Support\Branding::color($department->color, '#4f46e5'); @endphp
                <li data-reveal style="--reveal-index: {{ $i % 3 }}">
                    <a href="{{ route('departments.show', $department) }}" class="group flex h-full flex-col bg-paper p-8 transition hover:bg-paper-2">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-2 font-mono text-sm font-medium text-ink"><span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $color }}" aria-hidden="true"></span>{{ $department->short_name }}</span>
                            <span class="eyebrow">{{ trans_choice(':count event|:count events', $department->events_count) }}</span>
                        </div>
                        <h3 class="mt-10 font-display text-2xl leading-tight font-bold">{{ $department->name }}</h3>
                        @if ($department->description)
                            <p class="mt-3 line-clamp-2 text-sm text-ink-soft">{{ $department->description }}</p>
                        @endif
                        <span class="mt-8 h-1 w-10 rounded-full transition-all duration-500 group-hover:w-full" style="background: {{ $color }}"></span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
