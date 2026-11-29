@props(['checks', 'onlyProblems' => false])
@php
    $icons = ['ok' => 'heroicon-o-check-circle', 'warning' => 'heroicon-o-exclamation-triangle', 'failed' => 'heroicon-o-x-circle'];
    $colours = ['ok' => 'text-success-600 dark:text-success-400', 'warning' => 'text-warning-600 dark:text-warning-400', 'failed' => 'text-danger-600 dark:text-danger-400'];
    $labels = ['ok' => __('OK'), 'warning' => __('Warning'), 'failed' => __('Failed')];
    $rows = $onlyProblems ? array_values(array_filter($checks, fn (array $c): bool => $c['status'] !== 'ok')) : $checks;
@endphp
<ul class="divide-y divide-gray-100 text-sm dark:divide-white/5">
    @forelse ($rows as $check)
        <li class="flex items-start gap-3 py-2.5">
            <x-filament::icon :icon="$icons[$check['status']]" class="mt-0.5 h-5 w-5 shrink-0 {{ $colours[$check['status']] }}" />
            <div class="min-w-0">
                <p class="font-medium text-gray-950 dark:text-white">{{ $check['label'] }} <span class="sr-only">— {{ $labels[$check['status']] }}</span></p>
                <p class="text-gray-600 dark:text-gray-300">{{ $check['message'] }}</p>
            </div>
        </li>
    @empty
        <li class="flex items-center gap-3 py-2.5 text-gray-600 dark:text-gray-300">
            <x-filament::icon icon="heroicon-o-check-circle" class="h-5 w-5 text-success-600 dark:text-success-400" />
            {{ __('All checks passed.') }}
        </li>
    @endforelse
</ul>
