<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments.view');
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->participant?->getKey() === $payment->participant_id) {
            return true;
        }

        return $user->can('payments.view') && $payment->isManagedBy($user);
    }

    /**
     * Download the receipt PDF: paid payments only, by the payer or staff who can see payments.
     */
    public function receipt(User $user, Payment $payment): bool
    {
        return $payment->isPaid() && $this->view($user, $payment);
    }

    /**
     * Record on-spot / waived payments.
     */
    public function create(User $user): bool
    {
        return $user->can('payments.record');
    }

    public function update(User $user, Payment $payment): bool
    {
        return false;
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }
}
