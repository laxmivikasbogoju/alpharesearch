<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Plan checkout: invoice summary → pay via gateway → submit proof (route middleware: onboarded:pay). */
class CheckoutController extends Controller
{
    public function __construct(
        private PaymentGateway $gateway,
        private PaymentService $payments,
    ) {}

    public function show(Request $request, Plan $plan): View|RedirectResponse
    {
        abort_unless($plan->is_active, 404);
        $user = $request->user();

        if ($pending = $this->payments->pendingFor($user, $plan)) {
            return redirect()->route('payments.show', $pending)
                ->with('status', 'You already have a payment for this plan awaiting verification.');
        }

        $request->session()->forget(SubscribeController::SESSION_KEY);

        $activeSub = $user->activeSubscriptions()->where('plan_id', $plan->id)->orderByDesc('ends_at')->first();

        return view('checkout.show', [
            'plan' => $plan,
            'quote' => $this->payments->quote($plan),
            'gateway' => $this->gateway,
            'context' => $this->gateway->checkoutContext($user, $plan),
            'suitable' => $plan->isSuitableFor($user),
            'user' => $user,
            'renewalStartsAt' => $activeSub?->ends_at,
        ]);
    }

    public function store(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($plan->is_active, 404);
        $user = $request->user();

        if ($pending = $this->payments->pendingFor($user, $plan)) {
            return redirect()->route('payments.show', $pending);
        }

        $request->merge(['reference_id' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('reference_id')))]);

        $rules = $this->gateway->submissionRules($plan) + ['declaration' => ['accepted']];
        if (! $plan->isSuitableFor($user)) {
            $rules['suitability_ack'] = ['accepted'];
        }

        $request->validate($rules, [
            'reference_id.regex' => 'Enter the reference/transaction ID exactly as shown on your CeFCoM receipt (letters and numbers).',
            'reference_id.unique' => 'This reference ID has already been submitted. Contact us if you think this is a mistake.',
            'paid_on.after_or_equal' => 'Payments older than 60 days cannot be submitted online; please contact us.',
            'declaration.accepted' => 'Please confirm the declaration.',
            'screenshot.required' => 'Please upload your CeFCoM payment receipt or screenshot (JPG, PNG or PDF).',
            'suitability_ack.accepted' => 'Please acknowledge the suitability warning to continue.',
        ]);

        $payment = $this->gateway->submit($user, $plan, $request);

        return redirect()->route('payments.show', $payment)
            ->with('status', 'Thank you. Your payment details were submitted and will be verified shortly. We have emailed you an acknowledgement.');
    }
}
