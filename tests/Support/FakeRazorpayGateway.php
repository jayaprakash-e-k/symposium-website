<?php

namespace Tests\Support;

use App\Services\Payments\RazorpayGateway;
use App\Settings\PaymentSettings;

/**
 * Real Razorpay signature checks, but orders are created locally instead of over the network.
 */
class FakeRazorpayGateway extends RazorpayGateway
{
    public int $ordersCreated = 0;

    public function __construct(PaymentSettings $settings)
    {
        parent::__construct($settings);
    }

    public function createOrder(int $amountInPaise, string $receipt, array $notes = [], string $currency = 'INR'): array
    {
        $this->ordersCreated++;

        return ['id' => 'order_test_'.$this->ordersCreated.'_'.substr(md5($receipt), 0, 8), 'amount' => $amountInPaise, 'currency' => $currency];
    }
}
