<x-layouts.app :title="__('You are offline')" :noindex="true">
    <div class="mx-auto flex max-w-xl flex-col items-start px-4 py-20 sm:px-6">
        <p class="eyebrow">{{ __('Offline') }}</p>
        <h1 class="mt-3 font-display text-4xl leading-tight font-bold">{{ __('No connection right now.') }}</h1>
        <p class="mt-4 text-ink-soft">{{ __('This page needs the internet. Pages you opened before — like your pass — still work offline.') }}</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('pass.card') }}" class="btn-ink">{{ __('Open my pass') }}</a>
            <button type="button" class="btn-line" onclick="window.location.reload()">{{ __('Try again') }}</button>
        </div>
    </div>
</x-layouts.app>
