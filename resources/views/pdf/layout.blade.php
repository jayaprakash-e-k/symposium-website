@php
    /** @var \App\Mail\Support\Theme $theme */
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
        @page { margin: @yield('page-margin', '28px 32px'); }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2937; line-height: 1.45; margin: 0; }
        h1, h2, h3 { margin: 0; color: #111827; }
        .muted { color: #6b7280; }
        .primary { color: {{ $primary }}; }
        .brand-bar { background: {{ $primary }}; color: {{ $onPrimary }}; }
        .tint { background: {{ $tint }}; }
        table { border-collapse: collapse; width: 100%; }
        .grid th { background: {{ $primary }}; color: {{ $onPrimary }}; text-align: left; font-size: 10px; padding: 6px 7px; }
        .grid td { border-bottom: 1px solid #e5e7eb; padding: 6px 7px; font-size: 10px; vertical-align: top; }
        .grid tr:nth-child(even) td { background: #f9fafb; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .logo { max-height: 56px; max-width: 120px; }
        .footer-note { font-size: 9px; color: #9ca3af; }
        @yield('styles')
    </style>
</head>
<body>
    @yield('body')
</body>
</html>
