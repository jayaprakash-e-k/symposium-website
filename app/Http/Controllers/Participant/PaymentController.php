<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\EventRegistration;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\PdfService;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request, PaymentService $payments): View
    {
        $participant = $this->currentParticipant($request);

        return view('participant.payments.index', [
            'participant' => $participant,
            'payments' => $participant->payments()->visibleToParticipant()
                ->with(['payable' => fn (MorphTo $payable) => $payable->morphWith([EventRegistration::class => ['event']])])
                ->latest()->get(),
            'registrationFeeDue' => $payments->outstanding($participant),
            'eventDues' => $participant->ledRegistrations()->with('event')->get()
                ->map(fn (EventRegistration $r) => ['registration' => $r, 'due' => $payments->outstanding($r)])
                ->filter(fn (array $row) => $row['due'] > 0),
            'onlinePayments' => $payments->onlinePaymentsAvailable(),
        ]);
    }

    public function registrationFee(Request $request, PaymentService $payments): RedirectResponse
    {
        return redirect()->route('payments.checkout', $payments->startRegistrationFee($this->currentParticipant($request)));
    }

    public function eventFee(Request $request, EventRegistration $registration, PaymentService $payments): RedirectResponse
    {
        Gate::authorize('view', $registration);

        return redirect()->route('payments.checkout', $payments->startEventFee($registration, $this->currentParticipant($request)));
    }

    public function checkout(Request $request, Payment $payment, PaymentService $payments): View|RedirectResponse
    {
        abort_unless($payment->participant_id === $this->currentParticipant($request)->getKey(), 404);

        if ($payment->isPaid() || $payment->gateway_order_id === null) {
            return redirect()->route('payments.index');
        }

        $payment->loadMissing('payable');

        return view('participant.payments.checkout', [
            'payment' => $payment,
            'description' => $payment->payable instanceof EventRegistration ? $payment->payable->event->name : __('Symposium registration fee'),
            'key' => $payments->publicKey(),
            'user' => $this->currentUser($request),
        ]);
    }

    public function callback(Request $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:64'],
            'razorpay_payment_id' => ['required', 'string', 'max:64'],
            'razorpay_signature' => ['required', 'string', 'max:128'],
        ]);

        $payment = $payments->confirmCheckout($this->currentParticipant($request), $data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']);

        return redirect()->route('payments.index')->with('status', __('Payment of :amount received. Thank you!', ['amount' => $payment->formattedAmount()]));
    }

    /**
     * Receipt PDF for one of the participant's paid payments.
     */
    public function receipt(Payment $payment, PdfService $pdf): Response
    {
        Gate::authorize('receipt', $payment);

        return $pdf->paymentReceipt($payment)->download(PdfService::receiptFilename($payment));
    }
}
