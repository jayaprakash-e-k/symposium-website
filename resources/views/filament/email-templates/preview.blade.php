<div class="space-y-3">
    <div class="rounded-lg border border-gray-200 px-4 py-3 text-sm dark:border-white/10">
        <span class="text-gray-500 dark:text-gray-400">{{ __('Subject') }}:</span>
        <span class="font-medium text-gray-950 dark:text-white">{{ $subject }}</span>
    </div>
    {{-- Rendered in a sandboxed iframe: no scripts, no access to the panel. --}}
    <iframe sandbox="" srcdoc="{{ $html }}" title="{{ __('Email preview') }}" class="h-[70vh] w-full rounded-lg border border-gray-200 bg-white dark:border-white/10"></iframe>
</div>
