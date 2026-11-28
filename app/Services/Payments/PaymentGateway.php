<?php

namespace App\Services\Payments;

interface PaymentGateway
{
    /**
     * Whether online payments can currently be taken (enabled and configured).
     */
    public function isAvailable(): bool;

    public function publicKey(): ?string;

    /**
     * @param  array<string, string>  $notes
     * @return array{id: string, amount: int, currency: string}
     */
    public function createOrder(int $amountInPaise, string $receipt, array $notes = [], string $currency = 'INR'): array;

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool;

    public function verifyWebhookSignature(string $payload, string $signature): bool;
}
