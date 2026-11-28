<x-layouts.app :title="__('Complete payment')">
    <div class="px-4 py-12 sm:px-6">
    <div class="card mx-auto max-w-md">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('Complete your payment') }}</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $description }}</p>
        <div class="mt-6">
        <p class="text-3xl font-bold">{{ $payment->formattedAmount() }}</p>
        <button type="button" id="pay-button" class="btn-primary mt-6 w-full">{{ __('Pay securely with Razorpay') }}</button>
        <p class="mt-3 text-xs text-slate-500">{{ __('You will be redirected back here after payment. Do not close the window while the payment is processing.') }}</p>
        <a href="{{ route('payments.index') }}" class="mt-4 inline-block text-sm text-slate-500 hover:underline">{{ __('Cancel') }}</a>

        <form id="payment-callback" method="POST" action="{{ route('payments.callback') }}" class="hidden">
            @csrf
            <input type="hidden" name="razorpay_order_id">
            <input type="hidden" name="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature">
        </form>
        </div>
    </div>
    </div>

    @php
        $checkoutOptions = [
            'key' => $key,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'order_id' => $payment->gateway_order_id,
            'name' => $symposium->fullName(),
            'description' => $description,
            'prefill' => ['name' => $user->name, 'email' => $user->email, 'contact' => $user->phone],
            'theme' => ['color' => \App\Support\Branding::color($branding->primary_color, '#4f46e5')],
        ];
    @endphp

    @push('scripts')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            (function () {
                const options = @json($checkoutOptions);
                const form = document.getElementById('payment-callback');

                options.handler = function (response) {
                    form.elements.razorpay_order_id.value = response.razorpay_order_id;
                    form.elements.razorpay_payment_id.value = response.razorpay_payment_id;
                    form.elements.razorpay_signature.value = response.razorpay_signature;
                    form.submit();
                };

                const checkout = new Razorpay(options);
                document.getElementById('pay-button').addEventListener('click', () => checkout.open());
            })();
        </script>
    @endpush
</x-layouts.app>
