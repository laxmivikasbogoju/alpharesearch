<?php

namespace App\Services\Kra;

use App\Enums\KraStatus;
use App\Mail\KycStatusChangedMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/** Admin-side recording of a manual KRA check (used by the admin panel in Phase 6). Audited via activitylog. */
class KraStatusManager
{
    public function mark(User $client, KraStatus $status, User $admin, ?string $remarks = null): void
    {
        if (! $admin->isAdmin()) {
            throw new InvalidArgumentException('Only admins can set KRA status.');
        }

        if (in_array($status, [KraStatus::Rejected, KraStatus::NotFound], true) && blank($remarks)) {
            throw new InvalidArgumentException('Remarks are required when KYC is rejected or not found.');
        }

        $client->forceFill([
            'kra_status' => $status,
            'kra_remarks' => $remarks,
            'kra_checked_at' => now(),
            'kra_checked_by' => $admin->id,
        ])->save();

        if ($status !== KraStatus::Pending) {
            Mail::to($client->email)->queue(new KycStatusChangedMail($client));
        }
    }
}
