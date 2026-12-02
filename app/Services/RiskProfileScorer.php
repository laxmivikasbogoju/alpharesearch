<?php

namespace App\Services;

use App\Enums\RiskCategory;
use InvalidArgumentException;

/** Scores the questionnaire in config/risk_profile.php. */
class RiskProfileScorer
{
    private const ORDER = ['conservative' => 1, 'moderate' => 2, 'aggressive' => 3];

    /**
     * @param  array<string, string>  $answers  question key => option key
     * @return array{score: int, category: RiskCategory}
     */
    public function score(array $answers): array
    {
        $questions = config('risk_profile.questions');
        $score = 0;

        foreach ($questions as $key => $question) {
            $answer = $answers[$key] ?? null;
            if (! isset($question['options'][$answer])) {
                throw new InvalidArgumentException("Missing or invalid answer for {$key}.");
            }
            $score += (int) $question['options'][$answer][1];
        }

        $category = 'aggressive';
        foreach (config('risk_profile.bands') as $band => $max) {
            if ($score <= $max) {
                $category = $band;
                break;
            }
        }

        // Apply answer-based caps (never raise, only lower).
        foreach (config('risk_profile.caps', []) as $question => $map) {
            $cap = $map[$answers[$question] ?? ''] ?? null;
            if ($cap && self::ORDER[$cap] < self::ORDER[$category]) {
                $category = $cap;
            }
        }

        return ['score' => $score, 'category' => RiskCategory::from($category)];
    }
}
