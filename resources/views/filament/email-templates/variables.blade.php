@php /** @var \App\Services\Mail\TemplateDefinition $definition */ @endphp
<div class="space-y-3">
    <div>
        <p class="text-sm font-medium text-gray-950 dark:text-white">{{ __('Variables') }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Copy a token into the subject or body. Values are filled in for each recipient.') }}</p>
    </div>
    <ul class="max-h-[28rem] divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 text-sm dark:divide-white/5 dark:border-white/10">
        @foreach ($definition->variables as $name => $meta)
            @php($token = '{'.'{ '.$name.' }'.'}')
            <li class="flex items-start justify-between gap-3 px-3 py-2">
                <div class="min-w-0">
                    <code class="block truncate font-mono text-xs text-primary-600 dark:text-primary-400">{{ $token }}</code>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $meta['label'] }}@if (($meta['type'] ?? 'text') === 'html') · {{ __('block') }}@elseif (($meta['type'] ?? 'text') === 'url') · {{ __('link') }}@endif</span>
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
    <div class="rounded-lg bg-gray-50 p-3 text-xs text-gray-600 dark:bg-white/5 dark:text-gray-300">
        <p class="font-medium">{{ __('Button') }}</p>
        <code class="font-mono">{{ '{'.'{ button:View details|action_url }'.'}' }}</code>
        <p class="mt-1">{{ __('Put it on its own line. Use a link variable after the bar.') }}</p>
    </div>
</div>
