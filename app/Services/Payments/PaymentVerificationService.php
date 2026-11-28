<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Mail\PaymentRejectedMail;
use App\Mail\PaymentVerifiedMail;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use LogicException;
use Throwable;

/** Admin decisions on a payment. Each action is audited (activity log, causer = admin). */
class PaymentVerificationService
{
    public function __construct(
        private InvoiceService $invoices,
        private SubscriptionService $subscriptions,
    ) {}

    /** Mark verified → allocate invoice no. → create/extend subscription → email client with invoice PDF. */
    public function verify(Payment $payment, User $admin): Subscription
    {
        $this->assertAdmin($admin);

        $subscription = DB::transaction(function () use ($payment, $admin) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== PaymentStatus::Pending) {
                throw new LogicException("Payment {$locked->reference_id} is already {$locked->status->value}.");
            }

            $now = now();
            $locked->status = PaymentStatus::Verified;
            $locked->verified_by = $admin->id;
            $locked->verified_at = $now;
            $locked->rejection_reason = null;
            $locked->invoice_no = $this->invoices->nextNumber($now);
            $locked->save();

            $subscription = $this->subscriptions->activateFromPayment($locked);

            activity('payments')->performedOn($locked)->causedBy($admin)
                ->withProperties(['invoice_no' => $locked->invoice_no, 'subscription_id' => $subscription->id, 'ip' => request()->ip()])
                ->log('Payment verified');

            return $subscription;
        });

        $payment->refresh();

        // PDF generation happens after commit; if it fails, the download route regenerates it on demand.
        try {
            $this->invoices->store($payment);
        } catch (Throwable $e) {
            Log::error('Invoice PDF generation failed', ['payment' => $payment->id, 'error' => $e->getMessage()]);
        }

        Mail::to($payment->user->email)->queue(new PaymentVerifiedMail($payment->fresh()));

        return $subscription;
    }

    public function reject(Payment $payment, User $admin, string $reason): void
    {
        $this->assertAdmin($admin);
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        DB::transaction(function () use ($payment, $admin, $reason) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== PaymentStatus::Pending) {
                throw new LogicException("Payment {$locked->reference_id} is already {$locked->status->value}.");
            }

            $locked->status = PaymentStatus::Rejected;
            $locked->verified_by = $admin->id;
            $locked->verified_at = now();
            $locked->rejection_reason = trim($reason);
            $locked->save();

            activity('payments')->performedOn($locked)->causedBy($admin)
                ->withProperties(['reason' => trim($reason), 'ip' => request()->ip()])
                ->log('Payment rejected');
        });

        Mail::to($payment->user->email)->queue(new PaymentRejectedMail($payment->fresh()));
    }

    private function assertAdmin(User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw new InvalidArgumentException('Only admins can verify or reject payments.');
        }
    }
}
