@php
    /**
     * Template gallery: pick one ready-made design. Each card is the real layout with sample data.
     *
     * @var list<array{key: string, name: string, description: string, recolourable: bool, backgroundUrl: string, boxes: list<array<string, mixed>>, qrBox: array{x: float, y: float, size: float}|null}> $designs
     */
    $statePath = $getStatePath();
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <style>{!! \App\Support\PdfFonts::webCss(\App\Services\Certificates\CertificateFonts::allBundledFamilies()) !!}</style>
    <div x-data="{ state: $wire.$entangle(@js($statePath)) }" role="radiogroup" aria-label="{{ __('Certificate design') }}"
         style="display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 22rem), 1fr));">
        @foreach ($designs as $design)
            <button type="button" role="radio" wire:key="design-{{ $design['key'] }}"
                    x-on:click="state = @js($design['key'])"
                    x-bind:aria-checked="state === @js($design['key']) ? 'true' : 'false'"
                    x-bind:class="state === @js($design['key']) ? 'ring-2 ring-primary-600 dark:ring-primary-500' : 'ring-1 ring-gray-950/10 hover:ring-gray-950/30 dark:ring-white/10 dark:hover:ring-white/30'"
                    class="group overflow-hidden rounded-xl bg-white text-start transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:bg-white/5">
                <span class="block border-b border-gray-950/10 dark:border-white/10" style="container-type: inline-size;">
                    @include('filament.certificates.page', ['pageWidth' => 297, 'pageHeight' => 210, 'backgroundUrl' => $design['backgroundUrl'], 'boxes' => $design['boxes'], 'qrBox' => $design['qrBox'], 'outline' => false])
                </span>
                <span class="flex items-start justify-between gap-3 px-4 py-3">
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-gray-950 dark:text-white">{{ $design['name'] }}</span>
                        <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ $design['description'] }}@unless ($design['recolourable']) {{ __('Fixed colours.') }}@endunless</span>
                    </span>
                    <span x-show="state === @js($design['key'])" x-cloak class="shrink-0 rounded-full bg-primary-600 px-2 py-0.5 text-xs font-medium text-white">{{ __('Selected') }}</span>
                </span>
            </button>
        @endforeach
    </div>
</x-dynamic-component>
