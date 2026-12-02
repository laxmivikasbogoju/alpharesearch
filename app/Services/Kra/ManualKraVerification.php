<?php

namespace App\Services\Kra;

use App\Enums\KraStatus;
use App\Mail\KycPendingReviewMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/** Staff verify on the KRA portal and mark the result in the admin panel. */
class ManualKraVerification implements KraVerificationService
{
    public function submit(User $user): KraStatus
    {
        $user->forceFill([
            'kra_status' => KraStatus::Pending,
            'kra_remarks' => null,
            'kra_checked_at' => null,
            'kra_checked_by' => null,
        ])->save();

        Mail::to(config('ra.notify_email'))->queue(new KycPendingReviewMail($user));

        return KraStatus::Pending;
    }

    public function refresh(User $user): KraStatus
    {
        return $user->kra_status;
    }

    public function isAutomated(): bool
    {
        return false;
    }
}
