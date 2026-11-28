<?php

namespace App\Services\Kra;

use App\Enums\KraStatus;
use App\Models\User;

/**
 * KYC verification against a SEBI KYC Registration Agency (KRA).
 *
 * Implementations:
 *  - ManualKraVerification (default): the RA's staff look up the PAN on the KRA portal
 *    and record the outcome in the admin panel (KraStatusManager).
 *  - ApiKraVerification (stub): placeholder for a future CVL / NDML / CAMS / DotEx / KFintech KRA API.
 *
 * Select with KRA_DRIVER in .env (bound in AppServiceProvider).
 */
interface KraVerificationService
{
    /** Called when a client submits/changes their PAN. Returns the resulting status. */
    public function submit(User $user): KraStatus;

    /** Re-check status (API implementations query the KRA; manual returns the stored status). */
    public function refresh(User $user): KraStatus;

    /** True when status is determined automatically (no staff action needed). */
    public function isAutomated(): bool;
}
