<?php

namespace App\Http\Controllers;

use App\Enums\RecommendationStatus;
use App\Models\Plan;
use App\Models\Recommendation;
use App\Services\OnboardingService;
use App\Support\SubscriptionSummary;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Client dashboard: subscription status + research recommendations (subscription-gated). */
class DashboardController extends Controller
{
    public function __invoke(Request $request, OnboardingService $onboarding): View
    {
        $user = $request->user();
        $summary = SubscriptionSummary::for($user);

        $segments = $summary->active->pluck('plan.segment')->filter()->unique()
            ->mapWithKeys(fn ($s) => [$s => Plan::SEGMENTS[$s] ?? $s])->all();

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(RecommendationStatus::class)],
            'segment' => ['nullable', Rule::in(array_keys($segments))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $recommendations = null;
        if ($summary->hasAccess()) {
            // Reuse the active subscriptions (with plan) the summary already loaded.
            $recommendations = Recommendation::visibleTo($user, $summary->active)
                ->with(['plan', 'files', 'updates' => fn ($q) => $q->with('files')])
                ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->when($filters['segment'] ?? null, fn ($q, $v) => $q->where('segment', $v))
                ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('published_at', '>=', $v.' 00:00:00'))
                ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('published_at', '<=', $v.' 23:59:59'))
                ->orderByDesc('published_at')
                ->paginate(10)
                ->withQueryString();
        }

        return view('dashboard', [
            'user' => $user,
            'summary' => $summary,
            'recommendations' => $recommendations,
            'segments' => $segments,
            'filters' => $filters,
            'onboardingComplete' => $onboarding->isComplete($user),
            'pendingPayments' => $user->payments()->pending()->count(),
        ]);
    }
}
