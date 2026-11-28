<?php

namespace App\Services\Payments;

use App\Settings\PaymentSettings;
use App\Support\FormData;
use Razorpay\Api\Api;
use RuntimeException;

/**
 * Razorpay implementation. The razorpay/razorpay SDK is only needed when
 * online payments are enabled; without it the gateway reports unavailable.
 */
class RazorpayGateway implements PaymentGateway
{
    public function __construct(private PaymentSettings $settings) {}

    public function isAvailable(): bool
    {
        return $this->settings->online_payments_enabled
            && class_exists(Api::class)
            && filled($this->keyId())
            && filled($this->keySecret());
    }

    public function publicKey(): ?string
    {
        return $this->keyId();
    }

    public function createOrder(int $amountInPaise, string $receipt, array $notes = [], string $currency = 'INR'): array
    {
        if (! $this->isAvailable()) {
            throw new RuntimeException('Online payments are not available.');
        }

        $order = $this->client()->order->create([
            'amount' => $amountInPaise,
            'currency' => $currency,
            'receipt' => mb_substr($receipt, 0, 40),
            'notes' => $notes,
        ]);

        return [
            'id' => (string) $order['id'],
            'amount' => (int) $order['amount'],
            'currency' => (string) $order['currency'],
        ];
    }

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = $this->keySecret();

        if (blank($secret) || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $secret), $signature);
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret = $this->webhookSecret();

        if (blank($secret) || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }

    private function client(): Api
    {
        return new Api((string) $this->keyId(), (string) $this->keySecret());
    }

    private function keyId(): ?string
    {
        return $this->settings->razorpay_key_id ?: FormData::nullableTextOf(config('services.razorpay.key_id'));
    }

    private function keySecret(): ?string
    {
        return $this->settings->razorpay_key_secret ?: FormData::nullableTextOf(config('services.razorpay.key_secret'));
    }

    private function webhookSecret(): ?string
    {
        return $this->settings->razorpay_webhook_secret ?: FormData::nullableTextOf(config('services.razorpay.webhook_secret'));
    }
}
