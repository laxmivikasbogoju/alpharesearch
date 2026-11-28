<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * A way for clients to pay plan fees. Controllers only talk to this interface, so a future
 * CeFCoM API (or another SEBI-permitted gateway) can be plugged in via config without
 * touching controllers.
 *
 * Manual gateways (isManual() = true): the client pays outside the site, then submits proof;
 * an admin verifies. API gateways would redirect in checkoutContext()/submit() and confirm the
 * payment from a callback/webhook via PaymentVerificationService.
 */
interface PaymentGateway
{
    /** Stored in payments.method, e.g. "CEFCOM". */
    public function key(): string;

    public function label(): string;

    public function isManual(): bool;

    /** Extra data for the checkout view (instructions, external payment URL, etc.). */
    public function checkoutContext(User $user, Plan $plan): array;

    /** Validation rules for the checkout submission. */
    public function submissionRules(Plan $plan): array;

    /** Handle the checkout submission and return the created (pending) payment. */
    public function submit(User $user, Plan $plan, Request $request): Payment;
}
