@php /** @var array<string, array{label: string, sample: string}> $variables */ @endphp
<div class="space-y-3">
    <div>
        <p class="text-sm font-medium text-gray-950 dark:text-white">{{ __('Variables') }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Use them in any field’s text and mix with your own words, e.g. “for participating in :token”.', ['token' => '{'.'{ event.name }'.'}']) }}</p>
    </div>
    <ul class="max-h-[32rem] divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 text-sm dark:divide-white/5 dark:border-white/10">
        @foreach ($variables as $name => $meta)
            @php($token = '{'.'{ '.$name.' }'.'}')
            <li class="flex items-start justify-between gap-3 px-3 py-2">
                <div class="min-w-0">
                    <code class="block truncate font-mono text-xs text-primary-600 dark:text-primary-400">{{ $token }}</code>
                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $meta['label'] }}</span>
                    <span class="block truncate text-xs text-gray-400 dark:text-gray-500">{{ __('e.g.') }} {{ $meta['sample'] }}</span>
                </div>
                <button type="button"
                        x-data="{ copied: false }"
                        x-on:click="navigator.clipboard?.writeText(@js($token)); copied = true; setTimeout(() => copied = false, 1200)"
                        x-text="copied ? @js(__('Copied')) : @js(__('Copy'))"
                        class="shrink-0 rounded-md px-2 py-1 text-xs font-medium text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50 dark:text-gray-300 dark:ring-white/10 dark:hover:bg-white/5">
                    {{ __('Copy') }}
                </button>
            </li>
        @endforeach
    </ul>
</div>
