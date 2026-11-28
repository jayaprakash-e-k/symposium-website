<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class PaymentSettings extends Settings
{
    public bool $online_payments_enabled;

    public ?string $razorpay_key_id;

    public ?string $razorpay_key_secret;

    public ?string $razorpay_webhook_secret;

    public static function group(): string
    {
        return 'payments';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return ['razorpay_key_secret', 'razorpay_webhook_secret'];
    }
}
