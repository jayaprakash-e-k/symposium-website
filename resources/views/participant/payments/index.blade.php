@php use App\Support\Money; @endphp
<x-layouts.app :title="__('Payments')">
    <x-page-header :title="__('Payments')" />
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6">
        @if ($registrationFeeDue > 0 || $eventDues->isNotEmpty())
            <section class="card">
                <h2 class="text-lg font-semibold">{{ __('Amounts due') }}</h2>
                <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                    @if ($registrationFeeDue > 0)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <span>{{ __('Symposium registration fee') }} — <strong>{{ Money::format($registrationFeeDue) }}</strong></span>
                            @if ($onlinePayments)
                                <form method="POST" action="{{ route('payments.registration-fee') }}">@csrf<button class="btn-primary">{{ __('Pay online') }}</button></form>
                            @endif
                        </li>
                    @endif
                    @foreach ($eventDues as $row)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <span>{{ $row['registration']->event->name }} — <strong>{{ Money::format($row['due']) }}</strong></span>
                            @if ($onlinePayments)
                                <form method="POST" action="{{ route('payments.event-fee', $row['registration']) }}">@csrf<button class="btn-primary">{{ __('Pay online') }}</button></form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @unless ($onlinePayments)
                    <p class="mt-3 text-sm text-slate-500">{{ __('Online payment is not available. Please pay at the registration desk.') }}</p>
                @endunless
            </section>
        @endif

        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('Payment history') }}</h2>
            @if ($payments->isEmpty())
                <p class="mt-3 text-sm text-slate-500">{{ __('No payments yet.') }}</p>
            @else
                <table class="mt-4 min-w-full text-sm">
                    <thead class="text-left text-xs text-slate-500 uppercase"><tr><th class="py-2">{{ __('Date') }}</th><th>{{ __('For') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Method') }}</th><th>{{ __('Status') }}</th><th><span class="sr-only">{{ __('Receipt') }}</span></th></tr></thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="py-2">{{ ($payment->paid_at ?? $payment->created_at)->format('j M Y') }}</td>
                                <td>{{ $payment->payable instanceof \App\Models\EventRegistration ? $payment->payable->event->name : $payment->purpose->getLabel() }}</td>
                                <td>{{ $payment->formattedAmount() }}</td>
                                <td>{{ $payment->method->getLabel() }}</td>
                                <td><x-status-badge :status="$payment->status" /></td>
                                <td class="text-right">
                                    @if ($payment->isPaid())
                                        <a href="{{ route('payments.receipt', $payment) }}" class="link-underline text-sm">{{ __('Receipt') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
</x-layouts.app>
