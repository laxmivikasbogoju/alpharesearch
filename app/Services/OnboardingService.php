<?php

namespace App\Services;

use App\Enums\KraStatus;
use App\Models\CmsPage;
use App\Models\Consent;
use App\Models\User;
use App\Services\Otp\MobileOtpService;

/**
 * Onboarding steps, in order: profile → kyc → risk → consents.
 * A client is "onboarded" when all four are done with current consents.
 * Paying additionally requires KRA status = Verified (config ra.kra.require_verified_before_payment).
 */
class OnboardingService
{
    public const STEPS = [
        'profile' => 'Personal details',
        'kyc' => 'KYC via KRA',
        'risk' => 'Risk profile',
        'consents' => 'Agreements',
    ];

    public function __construct(private MobileOtpService $otp) {}

    public function isStepComplete(User $user, string $step): bool
    {
        return match ($step) {
            'profile' => $user->hasCompletedProfile() && (! $this->otp->enabled() || $user->mobile_verified_at !== null),
            'kyc' => $user->hasSubmittedKyc() && in_array($user->kra_status, [KraStatus::Pending, KraStatus::Verified], true),
            'risk' => $user->hasRiskProfile(),
            'consents' => $this->hasCurrentConsents($user),
        };
    }

    /** @return array<string, bool> */
    public function progress(User $user): array
    {
        return collect(self::STEPS)->keys()->mapWithKeys(fn ($s) => [$s => $this->isStepComplete($user, $s)])->all();
    }

    public function nextStep(User $user): ?string
    {
        foreach (array_keys(self::STEPS) as $step) {
            if (! $this->isStepComplete($user, $step)) {
                return $step;
            }
        }

        return null;
    }

    /** May the user open this step? (Steps unlock in order; completed steps can be revisited.) */
    public function canAccess(User $user, string $step): bool
    {
        $next = $this->nextStep($user);
        if ($next === null) {
            return true;
        }

        $keys = array_keys(self::STEPS);

        return array_search($step, $keys, true) <= array_search($next, $keys, true);
    }

    public function isComplete(User $user): bool
    {
        return $this->nextStep($user) === null;
    }

    /** Onboarded and (if configured) KRA-verified. */
    public function canPay(User $user): bool
    {
        return $this->isComplete($user)
            && (! config('ra.kra.require_verified_before_payment') || $user->kra_status === KraStatus::Verified);
    }

    /** Re-evaluate and stamp/clear onboarded_at. */
    public function sync(User $user): void
    {
        $complete = $this->isComplete($user);

        if ($complete && ! $user->onboarded_at) {
            $user->forceFill(['onboarded_at' => now()])->save();
        } elseif (! $complete && $user->onboarded_at) {
            $user->forceFill(['onboarded_at' => null])->save();
        }
    }

    /** @return array<string, string> slug => current version label, e.g. 'terms' => 'v3' */
    public function currentDocumentVersions(): array
    {
        $versions = CmsPage::whereIn('slug', array_keys(Consent::REQUIRED_DOCUMENTS))->pluck('version', 'slug');

        return collect(Consent::REQUIRED_DOCUMENTS)->keys()
            ->mapWithKeys(fn ($slug) => [$slug => 'v'.($versions[$slug] ?? 1)])
            ->all();
    }

    /** True if the user has accepted the current version of every required document. */
    public function hasCurrentConsents(User $user): bool
    {
        $accepted = $user->consents()->get(['document', 'version'])
            ->map(fn (Consent $c) => $c->document.'@'.$c->version)
            ->all();

        foreach ($this->currentDocumentVersions() as $slug => $version) {
            if (! in_array($slug.'@'.$version, $accepted, true)) {
                return false;
            }
        }

        return true;
    }
}
