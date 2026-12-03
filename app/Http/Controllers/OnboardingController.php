<?php

namespace App\Http\Controllers;

use App\Http\Requests\Onboarding\KycRequest;
use App\Http\Requests\Onboarding\ProfileRequest;
use App\Http\Requests\Onboarding\RiskProfileRequest;
use App\Models\CmsPage;
use App\Models\Consent;
use App\Models\RiskProfile;
use App\Services\Kra\KraVerificationService;
use App\Services\OnboardingService;
use App\Services\Otp\MobileOtpService;
use App\Services\RiskProfileScorer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(
        private OnboardingService $onboarding,
        private MobileOtpService $otp,
    ) {}

    /** Overview with progress; sends the user to the next incomplete step. */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $next = $this->onboarding->nextStep($user);

        if ($next && ! $request->session()->has('status') && ! $request->boolean('overview')) {
            return redirect()->route('onboarding.'.$next);
        }

        $this->onboarding->sync($user);

        return view('onboarding.index', [
            'user' => $user,
            'progress' => $this->onboarding->progress($user),
            'next' => $next,
            'canPay' => $this->onboarding->canPay($user),
            'intendedPlanId' => $request->session()->get(SubscribeController::SESSION_KEY),
        ]);
    }

    /* --------------------------------------------------------------- */
    /* Step 1 — profile                                                */
    /* --------------------------------------------------------------- */

    public function profile(Request $request): View
    {
        return view('onboarding.profile', $this->stepData($request, 'profile') + [
            'otpEnabled' => $this->otp->enabled(),
        ]);
    }

    public function saveProfile(ProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        // After KRA verification the name is locked to the verified KYC record.
        if ($user->isKycVerified() && $data['name'] !== $user->name) {
            return back()->withInput()->withErrors(['name' => 'Your name is locked after KYC verification. Contact us to change it.']);
        }

        if ($data['mobile'] !== $user->mobile) {
            $user->mobile_verified_at = null;
        }

        $user->fill($data);
        $user->profile_completed_at ??= now();
        $user->save();

        if ($this->otp->enabled() && ! $user->mobile_verified_at) {
            $this->otp->send($user);

            return redirect()->route('onboarding.profile')->with('otp_sent', true);
        }

        return $this->continue($request, 'profile');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        abort_unless($this->otp->enabled(), 404);
        $this->otp->send($request->user());

        return back()->with('otp_sent', true);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        abort_unless($this->otp->enabled(), 404);
        $request->validate(['otp' => ['required', 'digits:6']]);

        if (! $this->otp->verify($request->user(), $request->string('otp'))) {
            return back()->withErrors(['otp' => 'The code is incorrect or has expired. Request a new code if needed.'])->with('otp_sent', true);
        }

        return $this->continue($request, 'profile');
    }

    /* --------------------------------------------------------------- */
    /* Step 2 — KYC via KRA                                            */
    /* --------------------------------------------------------------- */

    public function kyc(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->guardStep($request, 'kyc')) {
            return $redirect;
        }

        return view('onboarding.kyc', $this->stepData($request, 'kyc'));
    }

    public function saveKyc(KycRequest $request, KraVerificationService $kra): RedirectResponse
    {
        if ($redirect = $this->guardStep($request, 'kyc')) {
            return $redirect;
        }

        $user = $request->user();

        // A verified PAN can only be changed by the compliance team.
        if ($user->isKycVerified()) {
            return redirect()->route('onboarding.kyc')->withErrors(['pan' => 'Your KYC is already verified. Contact us to change your PAN.']);
        }

        $user->pan = $request->validated('pan');
        $user->save();

        $kra->submit($user);

        return $this->continue($request, 'kyc');
    }

    /* --------------------------------------------------------------- */
    /* Step 3 — risk profile                                           */
    /* --------------------------------------------------------------- */

    public function risk(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->guardStep($request, 'risk')) {
            return $redirect;
        }

        return view('onboarding.risk', $this->stepData($request, 'risk') + [
            'questions' => config('risk_profile.questions'),
            'previous' => $request->user()->latestRiskProfile?->answers ?? [],
        ]);
    }

    public function saveRisk(RiskProfileRequest $request, RiskProfileScorer $scorer): RedirectResponse
    {
        if ($redirect = $this->guardStep($request, 'risk')) {
            return $redirect;
        }

        $user = $request->user();
        $answers = $request->answers();
        $result = $scorer->score($answers);

        DB::transaction(function () use ($user, $answers, $result, $request) {
            RiskProfile::create([
                'user_id' => $user->id,
                'answers' => $answers,
                'score' => $result['score'],
                'category' => $result['category'],
                'questionnaire_version' => config('risk_profile.version'),
                'ip' => $request->ip(),
            ]);
            $user->forceFill(['risk_category' => $result['category']])->save();
        });

        return $this->continue($request, 'risk')
            ->with('risk_result', "Your risk profile: {$result['category']->getLabel()} (score {$result['score']}).");
    }

    /* --------------------------------------------------------------- */
    /* Step 4 — consents                                               */
    /* --------------------------------------------------------------- */

    public function consents(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->guardStep($request, 'consents')) {
            return $redirect;
        }

        return view('onboarding.consents', $this->stepData($request, 'consents') + [
            'documents' => Consent::REQUIRED_DOCUMENTS,
            'versions' => $this->onboarding->currentDocumentVersions(),
            'pages' => CmsPage::whereIn('slug', array_keys(Consent::REQUIRED_DOCUMENTS))->get()->keyBy('slug'),
        ]);
    }

    public function saveConsents(Request $request): RedirectResponse
    {
        if ($redirect = $this->guardStep($request, 'consents')) {
            return $redirect;
        }

        $docs = array_keys(Consent::REQUIRED_DOCUMENTS);
        $rules = [];
        foreach ($docs as $doc) {
            $rules["accept.{$doc}"] = ['accepted'];
        }
        $request->validate($rules, ['accept.*.accepted' => 'Please read and accept this document.']);

        $user = $request->user();
        $versions = $this->onboarding->currentDocumentVersions();
        $ua = Str::limit((string) $request->userAgent(), 1000, '');

        DB::transaction(function () use ($docs, $user, $versions, $request, $ua) {
            foreach ($docs as $doc) {
                Consent::create([
                    'user_id' => $user->id,
                    'document' => $doc,
                    'version' => $versions[$doc],
                    'ip' => $request->ip(),
                    'user_agent' => $ua,
                    'accepted_at' => now(),
                ]);
            }
        });
        $this->onboarding->forget($user);

        return $this->continue($request, 'consents');
    }

    /* --------------------------------------------------------------- */

    private function guardStep(Request $request, string $step): ?RedirectResponse
    {
        if (! $this->onboarding->canAccess($request->user(), $step)) {
            return redirect()->route('onboarding.'.$this->onboarding->nextStep($request->user()))
                ->with('status', 'Please complete this step first.');
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function stepData(Request $request, string $step): array
    {
        return [
            'user' => $request->user(),
            'step' => $step,
            'steps' => OnboardingService::STEPS,
            'progress' => $this->onboarding->progress($request->user()),
        ];
    }

    private function continue(Request $request, string $completed): RedirectResponse
    {
        $user = $request->user()->fresh();
        $this->onboarding->sync($user);
        $next = $this->onboarding->nextStep($user);

        if ($next === null) {
            return redirect()->route('onboarding.index', ['overview' => 1])->with('status', 'Onboarding complete. Thank you!');
        }

        return redirect()->route('onboarding.'.$next)->with('status', OnboardingService::STEPS[$completed].' saved.');
    }
}
