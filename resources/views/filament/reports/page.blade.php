@php
    $data = $this->data();
    $filters = $this->filters();
@endphp
<x-filament-panels::page>
    {{-- Filters --}}
    <x-filament::section compact>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            @if (in_array('dates', $filters, true))
                <label class="block">
                    <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('From') }}</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model.live="from" :max="$until" />
                    </x-filament::input.wrapper>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Until') }}</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model.live="until" :min="$from" />
                    </x-filament::input.wrapper>
                </label>
            @endif
            @if ($this->departmentFilterEnabled())
                <label class="block">
                    <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Department') }}</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="department">
                            <option value="">{{ __('All departments') }}</option>
                            @foreach ($this->departmentOptions as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>
            @endif
            @if (in_array('category', $filters, true))
                <label class="block">
                    <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Category') }}</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="category">
                            <option value="">{{ __('All categories') }}</option>
                            @foreach ($this->categoryOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>
            @endif
            @if (in_array('event', $filters, true))
                <label class="block lg:col-span-1">
                    <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Event') }}</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="event">
                            <option value="">{{ __('All events') }}</option>
                            @foreach ($this->eventOptions as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>
            @endif
            <div class="flex items-center gap-3 lg:justify-end">
                @if ($this->hasActiveFilters())
                    <x-filament::link tag="button" wire:click="resetFilters" color="gray" size="sm" icon="heroicon-m-x-mark">{{ __('Reset') }}</x-filament::link>
                @endif
                <x-filament::loading-indicator wire:loading class="h-5 w-5 text-gray-400" />
            </div>
        </div>
        <p class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
            <span>{{ $this->scope()->describe() }}</span>
            <span title="{{ $this->generatedAt()->format('d M Y, h:i:s A') }}">
                {{ __('Generated :time', ['time' => $this->generatedAt()->diffForHumans()]) }}@if ($this->result['cached']) · {{ __('cached for up to :n min', ['n' => intdiv(\App\Services\Reports\ReportCache::TTL_SECONDS, 60)]) }}@endif
            </span>
        </p>
    </x-filament::section>

    {{-- Stats --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" wire:loading.class="opacity-60">
        @foreach ($data['stats'] as $stat)
            <div class="rounded-xl bg-white p-5 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                <p class="mt-2 truncate text-2xl font-semibold tracking-tight text-gray-950 tabular-nums dark:text-white" title="{{ $stat['value'] }}">{{ $stat['value'] }}</p>
                @if (! empty($stat['hint']))
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $stat['hint'] }}</p>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Charts --}}
    @if (count($data['charts']))
        <div @class(['grid gap-4', 'xl:grid-cols-2' => count($data['charts']) > 1]) wire:loading.class="opacity-60">
            @foreach ($data['charts'] as $chart)
                <x-filament::section :heading="$chart['title']" compact>
                    @include('filament.reports.partials.chart', ['chart' => $chart])
                </x-filament::section>
            @endforeach
        </div>
    @endif

    {{-- Tables --}}
    @foreach ($data['tables'] as $table)
        @include('filament.reports.partials.table', ['table' => $table])
    @endforeach
</x-filament-panels::page>
