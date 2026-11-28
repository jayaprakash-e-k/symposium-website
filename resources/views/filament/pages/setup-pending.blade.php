<x-filament-panels::page>
    <div class="mx-auto flex max-w-xl flex-col items-center gap-4 py-16 text-center">
        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
            <x-filament::icon icon="heroicon-o-wrench-screwdriver" class="h-7 w-7" />
        </div>
        <h2 class="text-xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ __('The symposium is being set up') }}</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('An administrator still needs to finish the first-time setup (college details, dates and registration). Your workspace will be available as soon as that is done.') }}
        </p>
        <x-filament::button tag="a" color="gray" icon="heroicon-o-arrow-path" :href="request()->url()">
            {{ __('Check again') }}
        </x-filament::button>
    </div>
</x-filament-panels::page>
