<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\OnboardingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Plan selection inside the client portal. */
class PlanController extends Controller
{
    public function index(Request $request, OnboardingService $onboarding): View
    {
        $user = $request->user();

        return view('plans.index', [
            'plans' => Plan::active()->get(),
            'canPay' => $onboarding->canPay($user),
            'activePlanIds' => $user->activeSubscriptions()->pluck('plan_id')->all(),
            'pendingPlanIds' => $user->payments()->pending()->pluck('plan_id')->all(),
            'user' => $user,
        ]);
    }
}
