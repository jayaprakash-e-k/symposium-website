@php
    /**
     * One certificate page drawn in the browser. Geometry uses percentages of the page and
     * container-query units for font sizes, so it scales to any width and matches the millimetre
     * layout of the PDF. The wrapping element must set `container-type: inline-size`.
     *
     * @var int $pageWidth
     * @var int $pageHeight
     * @var string|null $backgroundUrl
     * @var list<array<string, mixed>> $boxes
     * @var array{x: float, y: float, size: float}|null $qrBox
     * @var bool $outline
     */
    $outline ??= false;
    $pct = fn (float $mm, int $of): string => round($mm / $of * 100, 4).'%';
    // 1pt = 0.352778mm; font size as a share of the page width (cqw).
    $cqw = fn (float $pt): string => round($pt * 0.352778 / $pageWidth * 100, 4).'cqw';
@endphp
<div class="relative w-full bg-white" style="aspect-ratio: {{ $pageWidth }} / {{ $pageHeight }};">
    @if ($backgroundUrl)
        <img src="{{ $backgroundUrl }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-fill">
    @else
        {{ $slot ?? '' }}
    @endif

    @foreach ($boxes as $index => $box)
        <div class="absolute"
             @if ($outline) title="{{ __('Field :n', ['n' => $index + 1]) }}" @endif
             style="left: {{ $pct($box['x'], $pageWidth) }}; top: {{ $pct($box['y'], $pageHeight) }}; width: {{ $pct($box['width'], $pageWidth) }};
                    font-family: {{ $box['css_font'] }}; font-size: {{ $cqw($box['size']) }}; line-height: 1.2;
                    font-weight: {{ $box['bold'] ? 700 : 400 }}; font-style: {{ $box['italic'] ? 'italic' : 'normal' }};
                    color: {{ $box['color'] }}; text-align: {{ $box['align'] }};{{ $outline ? ' outline: 1px dashed rgba(99, 102, 241, .35);' : '' }}">{{ $box['text'] }}</div>
    @endforeach

    @if ($qrBox)
        <div class="absolute flex items-center justify-center bg-white font-mono text-gray-500 ring-1 ring-gray-400"
             style="left: {{ $pct($qrBox['x'], $pageWidth) }}; top: {{ $pct($qrBox['y'], $pageHeight) }}; width: {{ $pct($qrBox['size'], $pageWidth) }}; aspect-ratio: 1; font-size: 1.2cqw;">QR</div>
    @endif
</div>
