<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\DomainRuleException;
use App\Mail\PaymentReceiptMail;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Settings\RegistrationSettings;
use App\Support\FormData;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PaymentService
{
    public function __construct(
        private PaymentGateway $gateway,
        private RegistrationSettings $registration,
        private EventRegistrationService $registrations,
    ) {}

    public function onlinePaymentsAvailable(): bool
    {
        return $this->gateway->isAvailable();
    }

    public function publicKey(): ?string
    {
        return $this->gateway->publicKey();
    }

    /**
     * Amount (paise) still owed for a payable, after successful payments.
     */
    public function outstanding(Participant|EventRegistration $payable): int
    {
        $due = $payable instanceof Participant
            ? $this->registration->registration_fee
            : $payable->amountDue();

        if ($payable instanceof Participant && $payable->hasPaidRegistrationFee()) {
            return 0;
        }

        $paid = (int) $payable->payments()->where('status', PaymentStatus::Paid)->sum('amount');

        return max(0, $due - $paid);
    }

    public function startRegistrationFee(Participant $participant): Payment
    {
        return $this->startOnlinePayment($participant, $participant, PaymentPurpose::RegistrationFee, $this->outstanding($participant));
    }

    public function startEventFee(EventRegistration $registration, Participant $participant): Payment
    {
        if (! $registration->isLedBy($participant)) {
            throw new DomainRuleException('Only the team leader can pay for this registration.');
        }

        return $this->startOnlinePayment($participant, $registration, PaymentPurpose::EventFee, $this->outstanding($registration));
    }

    /**
     * Verify the Checkout.js callback for an order belonging to the participant.
     */
    public function confirmCheckout(Participant $participant, string $orderId, string $paymentId, string $signature): Payment
    {
        $payment = Payment::query()
            ->where('gateway_order_id', $orderId)
            ->where('participant_id', $participant->getKey())
            ->first();

        if ($payment === null || ! $this->gateway->verifyPaymentSignature($orderId, $paymentId, $signature)) {
            Log::warning('Rejected payment callback', ['order_id' => $orderId, 'participant_id' => $participant->getKey()]);

            throw new DomainRuleException('We could not verify this payment. If money was debited, it will be reconciled automatically.');
        }

        return $this->markPaid($payment, PaymentMethod::Razorpay, $paymentId);
    }

    /**
     * Handle a verified Razorpay webhook payload (decoded JSON).
     *
     * @param  array<array-key, mixed>  $payload
     */
    public function handleWebhook(array $payload): void
    {
        $input = FormData::from($payload);
        $event = $input->string('event');

        if (! in_array($event, ['payment.captured', 'order.paid'], true)) {
            return;
        }

        $orderId = $input->string('payload.payment.entity.order_id');
        $paymentId = $input->string('payload.payment.entity.id');
        $amount = $input->int('payload.payment.entity.amount');

        $payment = Payment::query()->where('gateway_order_id', $orderId)->first();

        if ($payment === null) {
            Log::notice('Webhook for unknown order', ['order_id' => $orderId]);

            return;
        }

        if ($amount !== $payment->amount) {
            Log::error('Webhook amount mismatch', ['payment' => $payment->getKey(), 'expected' => $payment->amount, 'received' => $amount]);

            return;
        }

        $this->markPaid($payment, PaymentMethod::Razorpay, $paymentId);
    }

    /**
     * Record a payment collected at the help desk (cash/UPI) or waived.
     */
    public function recordManual(Participant|EventRegistration $payable, User $staff, PaymentMethod $method, ?int $amount = null, ?string $reference = null): Payment
    {
        $purpose = $payable instanceof Participant ? PaymentPurpose::RegistrationFee : PaymentPurpose::EventFee;
        $participant = $payable instanceof Participant ? $payable : $payable->leader;
        $amount ??= $this->outstanding($payable);

        if ($method !== PaymentMethod::Waived && $amount <= 0) {
            throw new DomainRuleException('Nothing is due.');
        }

        $payment = new Payment([
            'participant_id' => $participant->getKey(),
            'purpose' => $purpose,
            'amount' => $method === PaymentMethod::Waived ? 0 : $amount,
            'currency' => Money::currency(),
            'method' => $method,
            'reference' => $reference,
        ]);
        $payment->payable()->associate($payable);
        $payment->forceFill(['status' => PaymentStatus::Created, 'recorded_by' => $staff->getKey()])->save();

        return $this->markPaid($payment, $method);
    }

    /**
     * Idempotently mark a payment as paid and apply its effects.
     */
    public function markPaid(Payment $payment, PaymentMethod $method, ?string $gatewayPaymentId = null): Payment
    {
        $justPaid = DB::transaction(function () use ($payment, $method, $gatewayPaymentId): bool {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                return false;
            }

            $locked->forceFill([
                'status' => PaymentStatus::Paid,
                'method' => $method,
                'gateway_payment_id' => $gatewayPaymentId ?? $locked->gateway_payment_id,
                'paid_at' => now(),
            ])->save();

            $payable = $locked->payable;

            if ($payable instanceof Participant && $this->outstanding($payable) === 0) {
                $payable->forceFill(['fee_paid_at' => now()])->save();
            }

            if ($payable instanceof EventRegistration && $this->outstanding($payable) === 0) {
                $payable->update(['status' => RegistrationStatus::Confirmed]);
            }

            $payment->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if ($justPaid) {
            $this->afterPaid($payment);
        }

        return $payment;
    }

    private function startOnlinePayment(Participant $participant, Model $payable, PaymentPurpose $purpose, int $amount): Payment
    {
        if (! $this->gateway->isAvailable()) {
            throw new DomainRuleException('Online payment is not available. Please pay at the registration desk.');
        }

        if ($amount <= 0) {
            throw new DomainRuleException('Nothing is due.');
        }

        $payment = new Payment([
            'participant_id' => $participant->getKey(),
            'purpose' => $purpose,
            'amount' => $amount,
            'currency' => Money::currency(),
            'method' => PaymentMethod::Razorpay,
        ]);
        $payment->payable()->associate($payable);
        $payment->forceFill(['status' => PaymentStatus::Created])->save();

        $order = $this->gateway->createOrder($amount, 'payment_'.$payment->id, [
            'payment_id' => (string) $payment->id,
            'participant' => (string) $participant->code,
            'purpose' => $purpose->value,
        ], $payment->currency);

        $payment->forceFill(['gateway_order_id' => $order['id']])->save();

        return $payment;
    }

    private function afterPaid(Payment $payment): void
    {
        try {
            $payment->loadMissing('participant.user', 'payable');
            Mail::to($payment->participant->user)->send(new PaymentReceiptMail($payment));

            if ($payment->payable instanceof EventRegistration && $payment->payable->status === RegistrationStatus::Confirmed) {
                $this->registrations->sendConfirmation($payment->payable);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
