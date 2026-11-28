@php
    /** @var \App\Models\IssuedCertificate|null $certificate */
    $symposiumName = app(\App\Settings\SymposiumSettings::class)->fullName();
@endphp
<x-layouts.app :title="__('Verify a certificate')" :description="__('Check that a certificate issued by :name is genuine.', ['name' => $symposiumName])" noindex>
    <x-page-header :eyebrow="$symposiumName" :title="__('Verify a certificate')" :subtitle="__('Enter the code printed under the QR code, or scan the QR code on the certificate.')" />

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-8">
        <form method="GET" action="{{ route('certificates.verify.form') }}" class="flex flex-col gap-3 sm:flex-row">
            <label for="certificate-code" class="sr-only">{{ __('Certificate code') }}</label>
            <input id="certificate-code" name="code" value="{{ $code }}" required maxlength="24" autocomplete="off" spellcheck="false"
                   placeholder="XXXX-XXXX-XXXX-XXXX" class="form-control font-mono tracking-widest uppercase sm:flex-1">
            <button type="submit" class="btn-ink justify-center">{{ __('Verify') }}</button>
        </form>

        @if ($code !== null)
            <div class="mt-10" role="status">
                @if ($certificate === null)
                    <div class="card border-red-300 dark:border-red-900">
                        <p class="eyebrow text-red-700 dark:text-red-400">{{ __('Not found') }}</p>
                        <h2 class="mt-2 font-display text-2xl font-bold">{{ __('No certificate matches this code.') }}</h2>
                        <p class="mt-2 text-sm text-ink-soft">{{ __('Check the code for typos. If it still does not match, the certificate was not issued by us.') }}</p>
                    </div>
                @elseif ($certificate->isRevoked())
                    <div class="card border-amber-300 dark:border-amber-900">
                        <p class="eyebrow text-amber-700 dark:text-amber-400">{{ __('Revoked') }}</p>
                        <h2 class="mt-2 font-display text-2xl font-bold">{{ __('This certificate is no longer valid.') }}</h2>
                        <p class="mt-2 text-sm text-ink-soft">{{ __('It was revoked on :date.', ['date' => $certificate->revoked_at->format('j F Y')]) }}</p>
                    </div>
                @else
                    <div class="card border-emerald-300 dark:border-emerald-900">
                        <p class="eyebrow text-emerald-700 dark:text-emerald-400">✓ {{ __('Valid certificate') }}</p>
                        <h2 class="mt-2 font-display text-3xl font-bold">{{ $certificate->recipient_name }}</h2>
                        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                            <div><dt class="eyebrow">{{ __('Certificate') }}</dt><dd class="mt-1 font-medium">{{ $certificate->type->title() }}@if ($certificate->position) — {{ $certificate->data['position'] ?? '' }}@endif</dd></div>
                            <div><dt class="eyebrow">{{ __('Event') }}</dt><dd class="mt-1 font-medium">{{ $certificate->data['event.name'] ?? '' ?: $symposiumName }}</dd></div>
                            <div><dt class="eyebrow">{{ __('Issued') }}</dt><dd class="mt-1 font-medium">{{ $certificate->issued_at->format('j F Y') }}</dd></div>
                            <div><dt class="eyebrow">{{ __('Code') }}</dt><dd class="mt-1 font-mono">{{ $certificate->code }}</dd></div>
                        </dl>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>
