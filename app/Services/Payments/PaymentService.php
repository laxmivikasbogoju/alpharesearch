<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Mail\PaymentReceivedMail;
use App\Mail\PaymentSubmittedMail;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class PaymentService
{
    /** @return array{amount: float, gst: float, gst_percent: float, total: float} */
    public function quote(Plan $plan): array
    {
        return [
            'amount' => round((float) $plan->fee, 2),
            'gst' => $plan->gst_amount,
            'gst_percent' => (float) $plan->gst_percent,
            'total' => $plan->total_fee,
        ];
    }

    public function pendingFor(User $user, Plan $plan): ?Payment
    {
        return $user->payments()->where('plan_id', $plan->id)->where('status', PaymentStatus::Pending)->latest()->first();
    }

    public function createPending(
        User $user,
        Plan $plan,
        string $method,
        string $referenceId,
        string $paidOn,
        float $amountPaid,
        ?UploadedFile $proof = null,
        ?string $remarks = null,
        bool $suitabilityAcknowledged = false,
    ): Payment {
        $quote = $this->quote($plan);
        $path = $proof?->store('payments/'.$user->id, 'local');

        try {
            $payment = DB::transaction(function () use ($user, $plan, $method, $referenceId, $paidOn, $amountPaid, $path, $remarks, $suitabilityAcknowledged, $quote) {
                $payment = new Payment([
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'method' => $method,
                    'reference_id' => strtoupper(trim($referenceId)),
                    'amount' => $quote['amount'],
                    'gst' => $quote['gst'],
                    'total' => $quote['total'],
                    'amount_paid' => $amountPaid,
                    'paid_on' => $paidOn,
                    'screenshot_path' => $path,
                    'client_remarks' => $remarks,
                ]);
                $payment->status = PaymentStatus::Pending;
                $payment->suitability_acknowledged_at = $suitabilityAcknowledged ? now() : null;
                $payment->save();

                return $payment;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        Mail::to(config('ra.notify_email'))->queue(new PaymentSubmittedMail($payment));
        Mail::to($user->email)->queue(new PaymentReceivedMail($payment));

        return $payment;
    }
}
