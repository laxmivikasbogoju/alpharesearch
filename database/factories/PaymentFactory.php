<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->onboarded(),
            'plan_id' => Plan::factory(),
            'method' => 'CEFCOM',
            'reference_id' => 'CEF'.fake()->unique()->numerify('##########'),
            'amount' => 0,
            'gst' => 0,
            'total' => 0,
            'paid_on' => fake()->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'status' => PaymentStatus::Pending,
        ];
    }

    public function configure(): static
    {
        // Derive amounts from the plan so totals are always consistent.
        return $this->afterMaking(function (Payment $p) {
            $plan = $p->plan ?? Plan::find($p->plan_id);
            if ($plan && (float) $p->total === 0.0) {
                $p->amount = $plan->fee;
                $p->gst = $plan->gst_amount;
                $p->total = $plan->total_fee;
                $p->amount_paid = $plan->total_fee;
            }
        });
    }

    public function status(PaymentStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
