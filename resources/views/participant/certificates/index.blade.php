<x-layouts.app :title="__('My certificates')" noindex>
    <x-page-header :eyebrow="__('Participant') . ' / ' . $participant->code" :title="__('My certificates')" :subtitle="__('Certificates appear here once the organisers issue them after each event.')" />
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        @if ($certificates->isEmpty())
            <div class="card text-center">
                <p>{{ __('No certificates yet.') }}</p>
                <p class="mt-1 text-sm text-ink-soft">{{ __('Participation certificates are issued to everyone marked present at an event; winners receive theirs when results are announced.') }}</p>
            </div>
        @else
            <ul class="grid gap-4 sm:grid-cols-2">
                @foreach ($certificates as $certificate)
                    <li class="card flex flex-col justify-between gap-4">
                        <div>
                            <p class="eyebrow">{{ $certificate->type->getLabel() }}@if ($certificate->position) · {{ $certificate->data['position'] ?? '' }}@endif</p>
                            <h2 class="mt-2 text-lg font-semibold">{{ $certificate->event?->name ?? ($certificate->data['symposium.full_name'] ?? '') }}</h2>
                            <p class="mt-1 font-mono text-xs text-ink-soft">{{ __('Issued :date', ['date' => $certificate->issued_at->format('j M Y')]) }} · {{ $certificate->code }}</p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('certificates.download', $certificate) }}" class="btn-ink">{{ __('Download PDF') }}</a>
                            <a href="{{ route('certificates.verify', $certificate->code) }}" class="btn-line" target="_blank" rel="noopener">{{ __('Verification page') }}</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
