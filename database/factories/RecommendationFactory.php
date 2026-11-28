<?php

namespace Database\Factories;

use App\Enums\RecommendationAction;
use App\Enums\RecommendationStatus;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recommendation>
 */
class RecommendationFactory extends Factory
{
    private const SYMBOLS = ['RELIANCE', 'TCS', 'INFY', 'HDFCBANK', 'ICICIBANK', 'LT', 'SBIN', 'ITC', 'ASIANPAINT', 'MARUTI', 'TITAN', 'SUNPHARMA'];

    public function definition(): array
    {
        $entry = fake()->numberBetween(200, 3500);

        return [
            'segment' => 'equity_cash',
            'instrument' => fake()->randomElement(self::SYMBOLS),
            'exchange' => 'NSE',
            'action' => RecommendationAction::Buy,
            'entry_low' => $entry,
            'entry_high' => round($entry * 1.015, 2),
            'target1' => round($entry * 1.08, 2),
            'target2' => round($entry * 1.15, 2),
            'stop_loss' => round($entry * 0.95, 2),
            'horizon' => fake()->randomElement(['2-4 weeks', '1-3 months', '3-6 months']),
            'rationale' => fake()->paragraphs(2, true),
            'status' => RecommendationStatus::Open,
            'created_by' => User::factory()->admin(),
        ];
    }

    public function published(?\DateTimeInterface $at = null): static
    {
        return $this->state(fn () => ['published_at' => $at ?? now()->subHour()]);
    }
}
