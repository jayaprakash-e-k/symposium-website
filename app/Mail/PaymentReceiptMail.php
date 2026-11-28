<?php

namespace App\Mail;

use App\Models\EventRegistration;
use App\Models\Payment;
use App\Services\PdfService;
use App\Support\Money;
use Illuminate\Mail\Mailables\Attachment;

class PaymentReceiptMail extends BrandedMailable
{
    public function __construct(public Payment $payment) {}

    public static function receiptNumber(Payment $payment): string
    {
        return $payment->receiptNumber();
    }

    public function templateKey(): string
    {
        return 'payment.receipt';
    }

    protected function recipient(): array
    {
        $this->payment->loadMissing('participant.user');

        return [$this->payment->participant->user->name, $this->payment->participant->user->email];
    }

    protected function templateVariables(): array
    {
        $payment = $this->payment->loadMissing('participant.user', 'payable');
        $payable = $payment->payable;
        $eventName = $payable instanceof EventRegistration ? $payable->event?->name : null;
        $number = self::receiptNumber($payment);
        $amount = Money::format($payment->amount, $payment->currency);
        $purpose = $payment->purpose->getLabel().($eventName ? ' — '.$eventName : '');
        $paidAt = ($payment->paid_at ?? now())->format('d M Y, h:i A');

        return [
            'payment.amount' => $amount,
            'payment.receipt_number' => $number,
            'payment.purpose' => $purpose,
            'payment.method' => $payment->method->getLabel(),
            'payment.transaction_id' => $payment->gateway_payment_id ?: $payment->reference,
            'payment.paid_at' => $paidAt,
            'participant.code' => $payment->participant->code,
            'action_url' => route('payments.index'),
            'amount_box' => $this->blocks()->highlight(__('Amount paid'), $amount, null, 'success'),
            'details_table' => $this->blocks()->infoTable([
                __('Receipt no.') => $number,
                __('Participant') => $payment->participant->user->name.' ('.$payment->participant->code.')',
                __('Purpose') => $purpose,
                __('Payment method') => $payment->method->getLabel(),
                __('Transaction ID') => $payment->gateway_payment_id ?: $payment->reference,
                __('Paid on') => $paidAt,
            ]),
        ];
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->payment->isPaid()) {
            return [];
        }

        $payment = $this->payment;

        return [
            Attachment::fromData(fn (): string => app(PdfService::class)->paymentReceipt($payment)->output(), PdfService::receiptFilename($payment))
                ->withMime('application/pdf'),
        ];
    }
}
