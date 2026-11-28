<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/** Three sample plans. REVIEW fees/scope with compliance (SEBI fee caps for individual/HUF clients apply). */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'equity-swing-quarterly',
                'name' => 'Equity Swing',
                'segment' => 'equity_cash',
                'tagline' => 'Short-to-medium term cash-segment ideas with defined risk levels.',
                'description' => 'Technically and fundamentally screened cash-market ideas with entry range, targets and stop-loss for every call.',
                'duration_days' => 90,
                'fee' => 7999,
                'features' => [
                    '4–8 research calls per month (no fixed count promised)',
                    'Entry range, targets & stop-loss on every call',
                    'Follow-up updates until the call is closed',
                    'Downloadable research note per call',
                ],
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'long-term-equity-annual',
                'name' => 'Long-Term Equity',
                'segment' => 'equity_cash',
                'tagline' => 'Fundamental research for investors with a multi-year horizon.',
                'description' => 'In-depth company research with valuation rationale, key risks and periodic review notes.',
                'duration_days' => 365,
                'fee' => 14999,
                'features' => [
                    'Detailed company research reports',
                    'Valuation rationale and key risk factors',
                    'Quarterly review notes on open ideas',
                    'Exit / hold updates when the thesis changes',
                ],
                'is_featured' => false,
                'sort_order' => 2,
            ],
            [
                'slug' => 'derivatives-monthly',
                'name' => 'Derivatives (F&O)',
                'segment' => 'fno',
                'min_risk_category' => 'aggressive',
                'tagline' => 'Index & stock derivative research for experienced, high-risk-tolerance clients.',
                'description' => 'Designed for clients whose risk profile is Aggressive. Most individual F&O traders incur net losses (SEBI study).',
                'duration_days' => 30,
                'fee' => 4999,
                'features' => [
                    'Index and stock F&O research calls',
                    'Strict stop-loss on every call',
                    'Suited to Aggressive risk profiles; others must acknowledge a suitability warning',
                    'Real-time updates in your dashboard',
                ],
                'is_featured' => false,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan + ['gst_percent' => 0, 'is_active' => true]);
        }
    }
}
