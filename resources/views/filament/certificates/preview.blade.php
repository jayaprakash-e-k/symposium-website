@php
    /**
     * Live designer preview with sample data.
     *
     * @var int $pageWidth
     * @var int $pageHeight
     * @var string|null $backgroundUrl
     * @var bool $hasUnsavedUpload
     * @var list<array<string, mixed>> $boxes
     * @var array{x: float, y: float, size: float}|null $qrBox
     */
@endphp
<div class="space-y-2">
    <style>{!! \App\Support\PdfFonts::webCss(\App\Services\Certificates\CertificateFonts::allBundledFamilies()) !!}</style>
    <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
        <span>{{ __('Live preview with sample data') }} · A4 {{ $pageWidth > $pageHeight ? __('landscape') : __('portrait') }} ({{ $pageWidth }} × {{ $pageHeight }} mm)</span>
        @if ($hasUnsavedUpload)
            <span>{{ __('New background shows after upload completes.') }}</span>
        @endif
    </div>
    <div class="overflow-hidden rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/10" style="container-type: inline-size;">
        @component('filament.certificates.page', ['pageWidth' => $pageWidth, 'pageHeight' => $pageHeight, 'backgroundUrl' => $backgroundUrl, 'boxes' => $boxes, 'qrBox' => $qrBox, 'signatures' => $signatures ?? [], 'outline' => true])
            <div class="absolute inset-[3%] rounded-sm border-2 border-dashed border-gray-300"></div>
            <div class="absolute inset-x-0 bottom-[6%] text-center text-xs text-gray-400">{{ __('Upload a background image (A4, 300 dpi: 3508 × 2480 px landscape), or start from the template gallery.') }}</div>
        @endcomponent
    </div>
    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Positions are measured in millimetres from the top-left corner of the page. Text wraps inside each field\'s width.') }}</p>
</div>
