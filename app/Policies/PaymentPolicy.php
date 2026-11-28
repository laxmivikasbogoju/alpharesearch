<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

/** Clients may only see their own payments, proofs and invoices. Admins act via the admin panel. */
class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return $user->isAdmin() || $payment->user_id === $user->id;
    }

    public function downloadInvoice(User $user, Payment $payment): bool
    {
        return $this->view($user, $payment) && $payment->isVerified();
    }
}
