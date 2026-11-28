<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true).' Plan';

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'segment' => fake()->randomElement(array_keys(Plan::SEGMENTS)),
            'tagline' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'duration_days' => fake()->randomElement([30, 90, 180, 365]),
            'fee' => fake()->randomElement([2999, 7999, 14999]),
            'gst_percent' => 18,
            'features' => [fake()->sentence(4), fake()->sentence(4), fake()->sentence(4)],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
