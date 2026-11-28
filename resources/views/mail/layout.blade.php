@php
    /** @var \App\Mail\Support\Theme $theme */
    $primary = $theme->primary();
    $onPrimary = $theme->onPrimary();
    $tint = $theme->tint();
    $logo = $theme->logoUrl();
    $font = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif";
    $socials = collect($contact->social_links ?? [])->filter(fn ($l) => filled($l['url'] ?? null) && str_starts_with((string) ($l['url'] ?? ''), 'http'));
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', $symposium->fullName())</title>
    <style>
        @media only screen and (max-width: 620px) {
            .container { width: 100% !important; }
            .px { padding-left: 20px !important; padding-right: 20px !important; }
            .stack { display: block !important; width: 100% !important; }
        }
        a { color: {{ $primary }}; }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#f3f4f6; -webkit-text-size-adjust:100%;">
    {{-- Preheader (inbox preview text) --}}
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#f3f4f6;">
        @yield('preheader')&nbsp;&#8204;&nbsp;&#8204;&nbsp;&#8204;&nbsp;&#8204;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f4f6;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px; background-color:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.08);">

                    {{-- Header --}}
                    <tr>
                        <td class="px" style="background-color:{{ $primary }}; padding:28px 36px;" align="left">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    @if ($logo)
                                        <td width="64" valign="middle" style="padding-right:16px;">
                                            <img src="{{ $logo }}" alt="{{ $branding->college_short_name }}" width="56" height="56" style="display:block; width:56px; height:56px; object-fit:contain; border-radius:8px; background:#ffffff; padding:4px;">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-family:{{ $font }}; color:{{ $onPrimary }};">
                                        <div style="font-size:20px; font-weight:700; letter-spacing:0.3px; line-height:1.3;">{{ $symposium->fullName() }}</div>
                                        <div style="font-size:13px; opacity:0.9; line-height:1.4; margin-top:2px;">{{ $branding->college_name }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td class="px" style="padding:36px 36px 12px 36px; font-family:{{ $font }}; font-size:15px; line-height:1.6; color:#374151;">
                            @hasSection('heading')
                                <h1 style="margin:0 0 16px 0; font-size:22px; line-height:1.3; font-weight:700; color:#111827;">@yield('heading')</h1>
                            @endif

                            @yield('content')

                            <p style="margin:28px 0 0 0;">
                                {{ __('Warm regards,') }}<br>
                                <strong style="color:#111827;">{{ $mailSignature ?: __('Organising Committee, :name', ['name' => $symposium->fullName()]) }}</strong>
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="px" style="padding:24px 36px 32px 36px; font-family:{{ $font }};">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1px solid #e5e7eb;">
                                <tr>
                                    <td style="padding-top:20px; font-size:13px; line-height:1.6; color:#6b7280;">
                                        @if ($contact->email || $contact->phone)
                                            <div style="margin-bottom:6px;">
                                                <strong style="color:#374151;">{{ __('Need help?') }}</strong>
                                                @if ($contact->email)
                                                    <a href="mailto:{{ $contact->email }}" style="color:{{ $primary }}; text-decoration:none;">{{ $contact->email }}</a>
                                                @endif
                                                @if ($contact->email && $contact->phone) &middot; @endif
                                                @if ($contact->phone)
                                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact->phone) }}" style="color:{{ $primary }}; text-decoration:none;">{{ $contact->phone }}</a>
                                                @endif
                                            </div>
                                        @endif

                                        @foreach (collect($contact->faculty_coordinators ?? [])->take(2) as $person)
                                            <div>{{ $person['name'] ?? '' }}@if (filled($person['phone'] ?? null)) &middot; {{ $person['phone'] }}@endif</div>
                                        @endforeach

                                        @if ($socials->isNotEmpty())
                                            <div style="margin-top:10px;">
                                                @foreach ($socials as $link)
                                                    <a href="{{ $link['url'] }}" style="display:inline-block; margin-right:12px; color:{{ $primary }}; text-decoration:none; font-weight:600;">{{ ucfirst($link['platform'] ?? __('Link')) }}</a>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if ($branding->college_address)
                                            <div style="margin-top:10px;">{{ $branding->college_address }}</div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px;">
                    <tr>
                        <td style="padding:16px 24px; font-family:{{ $font }}; font-size:11px; line-height:1.5; color:#9ca3af; text-align:center;">
                            {{ __('You received this email because of your involvement with :name at :college.', ['name' => $symposium->fullName(), 'college' => $branding->college_name]) }}
                            {{ __('This is an automated message.') }}
                            &copy; {{ now()->year }} {{ $branding->college_name }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
