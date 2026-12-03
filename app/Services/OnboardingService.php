<?php

namespace App\Services;

use App\Enums\KraStatus;
use App\Models\CmsPage;
use App\Models\Consent;
use App\Models\User;
use App\Services\Otp\MobileOtpService;
use App\Support\PublicContentCache;
use Illuminate\Support\Facades\Cache;
use WeakMap;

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

    /**
     * Per-request memo of the consents each user has accepted, keyed by the current Request object and then user id,
     * so one onboarding/checkout request checks consents once even though progress(), nextStep(),
     * canAccess(), isComplete() and canPay() all need it. Weak keys: a new request starts clean.
     *
     * @var WeakMap<object, array<int, list<string>>>
     */
    private WeakMap $consentMemo;

    public function __construct(private MobileOtpService $otp)
    {
        $this->consentMemo = new WeakMap;
    }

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
        $this->forget($user);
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
        // Changes only when an admin publishes a new CMS version; CmsPage events forget the key.
        return Cache::rememberForever(PublicContentCache::DOCUMENT_VERSIONS, function () {
            $versions = CmsPage::whereIn('slug', array_keys(Consent::REQUIRED_DOCUMENTS))->pluck('version', 'slug');

            return collect(Consent::REQUIRED_DOCUMENTS)->keys()
                ->mapWithKeys(fn ($slug) => [$slug => 'v'.($versions[$slug] ?? 1)])
                ->all();
        });
    }

    /** True if the user has accepted the current version of every required document. */
    public function hasCurrentConsents(User $user): bool
    {
        // Compared against the current versions on every call, so a newly published document
        // version takes effect immediately; only the user's accepted list is memoised.
        $accepted = $this->acceptedDocuments($user);

        foreach ($this->currentDocumentVersions() as $slug => $version) {
            if (! in_array($slug.'@'.$version, $accepted, true)) {
                return false;
            }
        }

        return true;
    }

    /** Drop the memoised consents for this user (Consent::created and saveConsents call this). */
    public function forget(User|int $user): void
    {
        $request = request();
        if (isset($this->consentMemo[$request])) {
            $memo = $this->consentMemo[$request];
            unset($memo[$user instanceof User ? $user->getKey() : $user]);
            $this->consentMemo[$request] = $memo;
        }
    }

    /** @return list<string> "document@version" entries the user has accepted, loaded once per request */
    private function acceptedDocuments(User $user): array
    {
        $request = request();
        $memo = $this->consentMemo[$request] ?? [];

        if (! array_key_exists($user->getKey(), $memo)) {
            $memo[$user->getKey()] = $user->consents()->get(['document', 'version'])
                ->map(fn (Consent $c) => $c->document.'@'.$c->version)
                ->all();
            $this->consentMemo[$request] = $memo;
        }

        return $memo[$user->getKey()];
    }
}
