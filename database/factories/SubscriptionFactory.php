<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->onboarded(),
            'plan_id' => Plan::factory(),
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->addDays(25),
            'status' => SubscriptionStatus::Active,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->subDays(40),
            'ends_at' => now()->subDays(10),
            'status' => SubscriptionStatus::Expired,
        ]);
    }
}
