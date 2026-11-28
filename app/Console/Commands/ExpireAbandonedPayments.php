<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:expire-abandoned')]
#[Description('Mark online checkouts that were opened but never paid (older than 24 hours) as not completed')]
class ExpireAbandonedPayments extends Command
{
    public function handle(): int
    {
        // Rows are kept for reconciliation. A late Razorpay webhook still marks an expired payment as paid.
        $count = Payment::query()->abandoned()->update(['status' => PaymentStatus::Expired->value, 'updated_at' => now()]);

        $this->components->info("{$count} abandoned online payment(s) marked as not completed.");

        return self::SUCCESS;
    }
}
