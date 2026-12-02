<?php

namespace Database\Factories;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '9'.fake()->numerify('#########'),
            'source' => 'direct',
            'category' => fake()->randomElement(array_keys(Complaint::CATEGORIES)),
            'subject' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'status' => ComplaintStatus::Received,
            'received_at' => now(),
        ];
    }
}
