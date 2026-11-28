{{-- Plain-text part: not interpreted as HTML, so values are printed unescaped on purpose. --}}
{!! $symposium->fullName() !!} — {!! $branding->college_name !!}
==========================================================

@yield('content')

{!! __('Warm regards,') !!}
{!! $mailSignature ?: __('Organising Committee, :name', ['name' => $symposium->fullName()]) !!}

----------------------------------------------------------
@if ($contact->email){!! __('Email') !!}: {!! $contact->email !!}
@endif
@if ($contact->phone){!! __('Phone') !!}: {!! $contact->phone !!}
@endif
@foreach (collect($contact->social_links ?? [])->filter(fn ($l) => filled($l['url'] ?? null)) as $link)
{!! ucfirst($link['platform'] ?? 'Link') !!}: {!! $link['url'] !!}
@endforeach
{!! __('This is an automated message from :college.', ['college' => $branding->college_name]) !!}
