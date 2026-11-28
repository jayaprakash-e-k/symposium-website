@php
    /**
     * Live designer preview. Geometry uses percentages of the page and container-query units for
     * font sizes, so it scales to any width and matches the millimetre layout of the PDF.
     *
     * @var int $pageWidth
     * @var int $pageHeight
     * @var string|null $backgroundUrl
     * @var list<array<string, mixed>> $boxes
     * @var array{x: float, y: float, size: float}|null $qrBox
     */
    $pct = fn (float $mm, int $of): string => round($mm / $of * 100, 4).'%';
    // 1pt = 0.352778mm; font size as a share of the page width (cqw).
    $cqw = fn (float $pt): string => round($pt * 0.352778 / $pageWidth * 100, 4).'cqw';
@endphp
<div class="space-y-2">
    <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
        <span>{{ __('Live preview with sample data') }} · A4 {{ $pageWidth > $pageHeight ? __('landscape') : __('portrait') }} ({{ $pageWidth }} × {{ $pageHeight }} mm)</span>
        @if ($hasUnsavedUpload)
            <span>{{ __('New background shows after upload completes.') }}</span>
        @endif
    </div>
    <div class="overflow-hidden rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/10" style="container-type: inline-size;">
        <div class="relative w-full bg-white" style="aspect-ratio: {{ $pageWidth }} / {{ $pageHeight }};">
            @if ($backgroundUrl)
                <img src="{{ $backgroundUrl }}" alt="" class="absolute inset-0 h-full w-full object-fill">
            @else
                <div class="absolute inset-[3%] rounded-sm border-2 border-dashed border-gray-300"></div>
                <div class="absolute inset-x-0 bottom-[6%] text-center text-xs text-gray-400">{{ __('Upload a background image (A4, 300 dpi: 3508 × 2480 px landscape)') }}</div>
            @endif

            @foreach ($boxes as $index => $box)
                <div class="absolute"
                     title="{{ __('Field :n', ['n' => $index + 1]) }}"
                     style="left: {{ $pct($box['x'], $pageWidth) }}; top: {{ $pct($box['y'], $pageHeight) }}; width: {{ $pct($box['width'], $pageWidth) }};
                            font-family: {{ $box['css_font'] }}; font-size: {{ $cqw($box['size']) }}; line-height: 1.2;
                            font-weight: {{ $box['bold'] ? 700 : 400 }}; font-style: {{ $box['italic'] ? 'italic' : 'normal' }};
                            color: {{ $box['color'] }}; text-align: {{ $box['align'] }}; outline: 1px dashed rgba(99, 102, 241, .35);">{{ $box['text'] }}</div>
            @endforeach

            @if ($qrBox)
                <div class="absolute flex items-center justify-center bg-white text-[1.2cqw] font-mono text-gray-500 ring-1 ring-gray-400"
                     style="left: {{ $pct($qrBox['x'], $pageWidth) }}; top: {{ $pct($qrBox['y'], $pageHeight) }}; width: {{ $pct($qrBox['size'], $pageWidth) }}; aspect-ratio: 1;">QR</div>
            @endif
        </div>
    </div>
    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Positions are measured in millimetres from the top-left corner of the page. Text wraps inside each field\'s width.') }}</p>
</div>
