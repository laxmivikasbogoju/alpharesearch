<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Entry point for the "Subscribe" button on each plan card.
 * Remembers the chosen plan, then routes the visitor to register/login → onboarding → payment.
 */
class SubscribeController extends Controller
{
    public const SESSION_KEY = 'intended_plan_id';

    public function __invoke(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        $request->session()->put(self::SESSION_KEY, $plan->id);

        if (! $request->user()) {
            return redirect()->route('register')->with('status', "You've chosen the {$plan->name} plan. Create your account to continue.");
        }

        // Checkout is behind `onboarded:pay`, which sends unfinished clients to onboarding first.
        return redirect()->route('checkout.show', $plan);
    }
}
