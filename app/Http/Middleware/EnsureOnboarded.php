<?php

namespace App\Http\Middleware;

use App\Services\OnboardingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `onboarded`: profile, KYC, risk profile and current consents must be complete.
 * Use `onboarded:pay` to also require KRA status = Verified (when configured).
 */
class EnsureOnboarded
{
    public function __construct(private OnboardingService $onboarding) {}

    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        $user = $request->user();

        if (! $this->onboarding->isComplete($user)) {
            return redirect()->route('onboarding.index')
                ->with('status', 'Please complete your onboarding first. SEBI requires KYC, risk profiling and your acceptance of our terms before we can offer research services.');
        }

        if ($level === 'pay' && ! $this->onboarding->canPay($user)) {
            return redirect()->route('onboarding.index')
                ->with('status', 'Your KYC is being verified with the KRA. You can choose a plan and pay once it is verified; we will email you.');
        }

        return $next($request);
    }
}
