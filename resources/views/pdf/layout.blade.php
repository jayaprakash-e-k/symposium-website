@php
    /**
     * Shared PDF shell in the website's editorial style: warm paper, ink rules, Space Grotesk
     * headings, JetBrains Mono labels and the brand colours from Settings → Branding.
     *
     * @var \App\Mail\Support\Theme $theme
     */
    $primary = $theme->primary();
    $onPrimary = $theme->onPrimary();
    $tint = $theme->tint();
    $accent = $theme->accent();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $documentTitle }}</title>
    <style>
        {!! \App\Support\PdfFonts::pdfCss() !!}
        @page { margin: @yield('page-margin', '28px 32px'); }
        * { box-sizing: border-box; }
        body { font-family: 'Instrument Sans', 'DejaVu Sans', sans-serif; font-size: 11px; color: #111113; line-height: 1.45; margin: 0; }
        h1, h2, h3, .display { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; color: #111113; margin: 0; letter-spacing: -0.4px; line-height: 1.05; }
        .mono { font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; }
        .eyebrow { font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-size: 7.5px; letter-spacing: 1.6px; text-transform: uppercase; color: #5b5a57; }
        .muted { color: #5b5a57; }
        .primary { color: {{ $primary }}; }
        .brand-bar { background: {{ $primary }}; color: {{ $onPrimary }}; }
        .tint { background: {{ $tint }}; }
        .paper { background: #f4f2ec; }
        .ink { background: #111113; color: #f4f2ec; }
        .rule { border-top: 1px solid #d6d3ca; }
        .rule-heavy { border-top: 2px solid #111113; }
        table { border-collapse: collapse; width: 100%; }
        .grid th { background: #111113; color: #f4f2ec; text-align: left; font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-weight: normal; font-size: 7.5px; letter-spacing: 1px; text-transform: uppercase; padding: 7px; }
        .grid td { border-bottom: 1px solid #dddad2; padding: 6px 7px; font-size: 10px; vertical-align: top; }
        .grid tr:nth-child(even) td { background: #f8f7f3; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .logo { max-height: 56px; max-width: 120px; }
        .strip td { height: 5px; padding: 0; font-size: 0; line-height: 0; }
        .footer-note { font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-size: 7.5px; letter-spacing: 0.6px; color: #8a8882; }
        @yield('styles')
    </style>
</head>
<body>
    @yield('body')
</body>
</html>
