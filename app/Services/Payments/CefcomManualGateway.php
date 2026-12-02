<?php

namespace App\Services\Payments;

use App\Models\CmsPage;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Support\CmsRenderer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CeFCoM (Centralised Fee Collection Mechanism, BSE with MF Utilities).
 * No public API is available to small RAs, so the client pays on CeFCoM and submits the
 * transaction reference here; staff verify it against the CeFCoM statement.
 */
class CefcomManualGateway implements PaymentGateway
{
    public function __construct(private PaymentService $payments) {}

    public function key(): string
    {
        return 'CEFCOM';
    }

    public function label(): string
    {
        return 'CeFCoM';
    }

    public function isManual(): bool
    {
        return true;
    }

    public function checkoutContext(User $user, Plan $plan): array
    {
        $page = CmsPage::findBySlug('cefcom-instructions');

        return [
            'payUrl' => ra_setting('cefcom_info_url'),
            'instructionsHtml' => $page ? CmsRenderer::render($page) : null,
        ];
    }

    public function submissionRules(Plan $plan): array
    {
        $total = $this->payments->quote($plan)['total'];

        return [
            'reference_id' => ['required', 'string', 'regex:/^[A-Z0-9\/_-]{6,64}$/', Rule::unique('payments', 'reference_id')],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.now()->subDays(60)->toDateString()],
            'amount_paid' => ['required', 'numeric', function (string $attr, mixed $value, Closure $fail) use ($total) {
                if (abs((float) $value - $total) > 0.009) {
                    $fail('The amount paid must match the invoice total of '.inr($total).'. If you paid a different amount, please contact us before submitting.');
                }
            }],
            'screenshot' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,pdf', 'mimetypes:image/jpeg,image/png,application/pdf'],
            'client_remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function submit(User $user, Plan $plan, Request $request): Payment
    {
        return $this->payments->createPending(
            user: $user,
            plan: $plan,
            method: $this->key(),
            referenceId: $request->string('reference_id')->toString(),
            paidOn: $request->string('paid_on')->toString(),
            amountPaid: (float) $request->input('amount_paid'),
            proof: $request->file('screenshot'),
            remarks: $request->input('client_remarks'),
            suitabilityAcknowledged: $request->boolean('suitability_ack'),
        );
    }
}
