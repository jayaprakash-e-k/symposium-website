{{-- Designed certificate: background image + text boxes placed in millimetres. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $documentTitle }}</title>
    <style>
        {!! $fontCss !!}
        @page { margin: 0; }
        * { margin: 0; padding: 0; }
        html, body { width: {{ $pageWidth }}mm; height: {{ $pageHeight }}mm; }
        body { font-family: 'DejaVu Sans', sans-serif; position: relative; overflow: hidden; }
        .bg { position: absolute; left: 0; top: 0; width: {{ $pageWidth }}mm; height: {{ $pageHeight }}mm; }
        .box { position: absolute; line-height: 1.2; white-space: normal; }
        .qr { position: absolute; }
    </style>
</head>
<body>
    @if ($background)
        <img src="{{ $background }}" class="bg" alt="">
    @endif
    @foreach ($boxes as $box)
        <div class="box" style="left: {{ $box['x'] }}mm; top: {{ $box['y'] }}mm; width: {{ $box['width'] }}mm; font-family: '{{ $box['pdf_font'] }}', 'DejaVu Sans'; font-size: {{ $box['size'] }}pt; font-weight: {{ $box['bold'] ? 'bold' : 'normal' }}; font-style: {{ $box['italic'] ? 'italic' : 'normal' }}; color: {{ $box['color'] }}; text-align: {{ $box['align'] }};">{{ $box['text'] }}</div>
    @endforeach
    @foreach ($signatures ?? [] as $signature)
        <div class="box" style="left: {{ $signature['x'] }}mm; top: {{ $signature['y'] }}mm; width: {{ $signature['width'] }}mm; text-align: {{ $signature['align'] }}; font-family: '{{ $signature['pdf_font'] }}', 'DejaVu Sans'; font-size: {{ $signature['size'] }}pt; color: {{ $signature['color'] }};">
            <div style="height: {{ $signature['height'] }}mm;">
                @if ($signature['image'])
                    <img src="{{ $signature['image'] }}" alt="" style="max-height: {{ $signature['height'] }}mm; max-width: {{ $signature['width'] }}mm;">
                @endif
            </div>
            @php $rule = $signature['show_line'] ? 'border-top: 0.3mm solid '.$signature['color'].';' : ''; @endphp
            @if ($signature['show_name'])
                <div style="{{ $rule }} padding-top: 1mm; font-weight: bold;">{{ $signature['name'] }}</div>
            @endif
            @if ($signature['show_designation'])
                <div style="{{ $signature['show_name'] ? '' : $rule.' padding-top: 1mm;' }}">{{ $signature['designation'] }}</div>
            @endif
        </div>
    @endforeach
    @if ($qrBox && $qr)
        <img src="{{ $qr }}" class="qr" alt="" style="left: {{ $qrBox['x'] }}mm; top: {{ $qrBox['y'] }}mm; width: {{ $qrBox['size'] }}mm; height: {{ $qrBox['size'] }}mm;">
    @endif
</body>
</html>
