@php use App\Support\Money; @endphp
<a href="{{ route('events.show', $event) }}" class="group flex h-full flex-col rounded-3xl border border-rule bg-paper p-7 transition hover:-translate-y-1 hover:border-ink" data-reveal>
    <div class="flex items-center justify-between gap-2">
        <span class="eyebrow">{{ $event->category->getLabel() }}@if ($label = $event->departmentLabel()) · {{ $label }}@endif</span>
        <span class="font-mono text-xs">{{ $event->isFree() ? __('Free') : Money::format($event->fee).($event->fee_mode === \App\Enums\FeeMode::PerMember ? ' / '.__('member') : '') }}</span>
    </div>
    <h3 class="mt-8 font-display text-3xl leading-tight font-bold">{{ $event->name }}</h3>
    <p class="mt-3 line-clamp-3 flex-1 text-sm text-ink-soft">{{ $event->description }}</p>
    <div class="mt-6 flex items-center justify-between border-t border-rule pt-4 text-sm">
        <span>{{ $event->starts_at?->format('d M · g:i A') }} · {{ $event->is_team ? __('Team of :n', ['n' => $event->teamSizeLabel()]) : __('Solo') }}</span>
        <span class="text-xl transition group-hover:-rotate-45 group-hover:text-brand" aria-hidden="true">&rarr;</span>
    </div>
</a>
