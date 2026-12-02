<?php

namespace Database\Factories;

use App\Enums\KraStatus;
use App\Enums\RiskCategory;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'role' => Role::Client,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mobile' => '9'.fake()->numerify('#########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'kra_status' => KraStatus::Pending,
            'is_active' => true,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin, 'kra_status' => KraStatus::NotFound]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /** Profile + KYC (verified) + risk profile + consents flags set. Consent rows are created by the seeder/tests as needed. */
    public function onboarded(): static
    {
        return $this->state(fn () => [
            'pan' => strtoupper(fake()->lexify('?????')).fake()->numerify('####').strtoupper(fake()->randomLetter()),
            'dob' => fake()->dateTimeBetween('-60 years', '-21 years')->format('Y-m-d'),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'profile_completed_at' => now(),
            'kra_status' => KraStatus::Verified,
            'kra_checked_at' => now(),
            'risk_category' => fake()->randomElement(RiskCategory::cases()),
            'onboarded_at' => now(),
        ]);
    }
}
