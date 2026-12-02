<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Models\Subscription;

class SubscriptionService
{
    /**
     * Create the subscription for a verified payment.
     * Starts on the verification date — or, if the client already has an active/queued
     * subscription to the same plan, the day that one ends (renewal = extension, no days lost).
     */
    public function activateFromPayment(Payment $payment): Subscription
    {
        $existing = Subscription::where('payment_id', $payment->id)->first();
        if ($existing) {
            return $existing; // idempotent
        }

        $plan = $payment->plan;
        $start = $payment->verified_at ?? now();

        $latestEnd = Subscription::where('user_id', $payment->user_id)
            ->where('plan_id', $plan->id)
            ->where('status', SubscriptionStatus::Active)
            ->where('ends_at', '>', $start)
            ->max('ends_at');

        if ($latestEnd) {
            $start = \Illuminate\Support\Carbon::parse($latestEnd);
        }

        return Subscription::create([
            'user_id' => $payment->user_id,
            'plan_id' => $plan->id,
            'payment_id' => $payment->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays($plan->duration_days),
            'status' => SubscriptionStatus::Active,
        ]);
    }
}
