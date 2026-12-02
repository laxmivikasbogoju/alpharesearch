<?php

namespace App\Services\Kra;

use App\Enums\KraStatus;
use App\Models\User;
use RuntimeException;

/**
 * STUB — future KRA API integration (CVL / NDML / CAMS / DotEx / KFintech).
 *
 * Implementation notes for later:
 *  - KRA APIs require the RA to be registered as an intermediary with the KRA and usually need
 *    a static outbound IP and client certificates/credentials — generally NOT available on
 *    Hostinger shared hosting. Consider a small relay service if needed.
 *  - Typical flow: "PAN inquiry" → returns KYC status codes (e.g. registered / on hold /
 *    rejected / not available). Map them to KraStatus here.
 *  - Persist the raw KRA response reference in kra_remarks for audit.
 *  - Set KRA_DRIVER=api once implemented.
 */
class ApiKraVerification implements KraVerificationService
{
    public function submit(User $user): KraStatus
    {
        return $this->refresh($user);
    }

    public function refresh(User $user): KraStatus
    {
        throw new RuntimeException('KRA API integration is not implemented. Set KRA_DRIVER=manual.');
    }

    public function isAutomated(): bool
    {
        return true;
    }
}
