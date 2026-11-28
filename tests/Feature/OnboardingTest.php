<?php

use App\Enums\KraStatus;
use App\Enums\RiskCategory;
use App\Mail\KycPendingReviewMail;
use App\Mail\KycStatusChangedMail;
use App\Models\CmsPage;
use App\Models\Consent;
use App\Models\User;
use App\Services\Kra\KraStatusManager;
use App\Services\OnboardingService;
use App\Services\RiskProfileScorer;
use Database\Seeders\CmsPageSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed(CmsPageSeeder::class);
    Mail::fake();

    // A route protected like the Phase 4 payment pages, to test gating.
    Route::middleware(['web', 'auth', 'verified', 'onboarded:pay'])->get('/_test/pay', fn () => 'pay-ok');
    Route::middleware(['web', 'auth', 'verified', 'onboarded'])->get('/_test/onboarded', fn () => 'onboarded-ok');
});

function riskAnswers(string $level = 'mid'): array
{
    // Pick the option with the lowest / a middle / the highest score for each question.
    return collect(config('risk_profile.questions'))
        ->map(function ($q) use ($level) {
            $byScore = collect($q['options'])->sortBy(fn ($o) => $o[1]);

            return match ($level) {
                'low' => $byScore->keys()->first(),
                'high' => $byScore->keys()->last(),
                default => $byScore->keys()->get(intdiv($byScore->count(), 2)),
            };
        })
        ->all();
}

function allConsents(): array
{
    return ['accept' => collect(Consent::REQUIRED_DOCUMENTS)->map(fn () => '1')->all()];
}

it('walks a client through all four steps and records everything', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/onboarding')->assertRedirect(route('onboarding.profile'));

    // 1. Profile
    $this->post(route('onboarding.profile.save'), [
        'name' => 'Asha  Verma', 'mobile' => '98765 43210', 'dob' => '1990-05-01', 'address' => '12 MG Road, Bengaluru 560001',
    ])->assertRedirect(route('onboarding.kyc'));

    // 2. KYC
    $this->post(route('onboarding.kyc.save'), ['pan' => 'abcpv1234k', 'name_matches_pan' => '1'])
        ->assertRedirect(route('onboarding.risk'));
    Mail::assertQueued(KycPendingReviewMail::class);

    // 3. Risk profile
    $this->post(route('onboarding.risk.save'), ['answers' => riskAnswers('mid'), 'declaration' => '1'])
        ->assertRedirect(route('onboarding.consents'));

    // 4. Consents
    $this->post(route('onboarding.consents.save'), allConsents())
        ->assertRedirect(route('onboarding.index', ['overview' => 1]));

    $user->refresh();
    expect($user->name)->toBe('Asha Verma')
        ->and($user->dob)->toBe('1990-05-01')
        ->and($user->pan)->toBe('ABCPV1234K')
        ->and($user->masked_pan)->toBe('ABCPV****K')
        ->and($user->kra_status)->toBe(KraStatus::Pending)
        ->and($user->risk_category)->not->toBeNull()
        ->and($user->riskProfiles()->count())->toBe(1)
        ->and($user->consents()->count())->toBe(4)
        ->and($user->consents()->first()->ip)->toBe('127.0.0.1')
        ->and($user->onboarded_at)->not->toBeNull();
});

it('does not let clients skip ahead', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('onboarding.risk'))->assertRedirect(route('onboarding.profile'));
    $this->post(route('onboarding.consents.save'), allConsents())->assertRedirect(route('onboarding.profile'));

    expect($user->consents()->count())->toBe(0);
});

it('rejects minors, bad PAN formats and duplicate PANs', function () {
    User::factory()->create(['pan' => 'ABCPV1234K']);
    $user = User::factory()->create(['profile_completed_at' => now(), 'dob' => '1990-01-01', 'address' => 'Somewhere long enough']);

    $this->actingAs($user)->post(route('onboarding.profile.save'), [
        'name' => 'Kid', 'mobile' => '9876543210', 'dob' => now()->subYears(17)->toDateString(), 'address' => '12 MG Road, Bengaluru',
    ])->assertSessionHasErrors('dob');

    $this->post(route('onboarding.kyc.save'), ['pan' => 'ABC123', 'name_matches_pan' => '1'])->assertSessionHasErrors('pan');
    $this->post(route('onboarding.kyc.save'), ['pan' => 'abcpv1234k', 'name_matches_pan' => '1'])->assertSessionHasErrors('pan');
});

it('gates payment on onboarding and on KRA verification', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/_test/pay')->assertRedirect(route('onboarding.index'));

    // Complete onboarding but KYC still pending.
    $user->forceFill(['pan' => 'ABCPV1234K', 'dob' => '1990-01-01', 'address' => 'x', 'profile_completed_at' => now(), 'kra_status' => KraStatus::Pending, 'risk_category' => RiskCategory::Moderate])->save();
    foreach (app(OnboardingService::class)->currentDocumentVersions() as $doc => $v) {
        Consent::create(['user_id' => $user->id, 'document' => $doc, 'version' => $v, 'accepted_at' => now()]);
    }

    $this->get('/_test/onboarded')->assertOk();
    $this->get('/_test/pay')->assertRedirect(route('onboarding.index'));

    app(KraStatusManager::class)->mark($user, KraStatus::Verified, User::factory()->admin()->create(), 'Verified on CVL KRA');
    Mail::assertQueued(KycStatusChangedMail::class);

    $this->get('/_test/pay')->assertOk()->assertSee('pay-ok');
});

it('lets payment proceed without verification when the RA disables that requirement', function () {
    config(['ra.kra.require_verified_before_payment' => false]);
    $user = User::factory()->onboarded()->create(['kra_status' => KraStatus::Pending]);
    foreach (app(OnboardingService::class)->currentDocumentVersions() as $doc => $v) {
        Consent::create(['user_id' => $user->id, 'document' => $doc, 'version' => $v, 'accepted_at' => now()]);
    }

    $this->actingAs($user)->get('/_test/pay')->assertOk();
});

it('requires fresh consent when a document version changes', function () {
    $user = User::factory()->onboarded()->create();
    $service = app(OnboardingService::class);
    foreach ($service->currentDocumentVersions() as $doc => $v) {
        Consent::create(['user_id' => $user->id, 'document' => $doc, 'version' => $v, 'accepted_at' => now()]);
    }
    expect($service->isComplete($user))->toBeTrue();

    CmsPage::where('slug', 'mitc')->first()->update(['body' => '<p>Updated MITC</p>']);

    expect($service->isComplete($user->fresh()))->toBeFalse()
        ->and($service->nextStep($user->fresh()))->toBe('consents');
});

it('requires a fresh PAN when KYC is rejected, and locks name/PAN once verified', function () {
    $user = User::factory()->onboarded()->create(['name' => 'Asha Verma', 'kra_status' => KraStatus::Rejected]);
    $service = app(OnboardingService::class);
    expect($service->isStepComplete($user, 'kyc'))->toBeFalse();

    $user->forceFill(['kra_status' => KraStatus::Verified])->save();
    $this->actingAs($user)->post(route('onboarding.kyc.save'), ['pan' => 'ZZZPV1234K', 'name_matches_pan' => '1'])->assertSessionHasErrors('pan');
    $this->post(route('onboarding.profile.save'), ['name' => 'Someone Else', 'mobile' => '9876543210', 'dob' => '1990-01-01', 'address' => '12 MG Road, Bengaluru'])->assertSessionHasErrors('name');
});

it('scores the risk questionnaire into categories with caps', function () {
    $scorer = app(RiskProfileScorer::class);

    expect($scorer->score(riskAnswers('low'))['category'])->toBe(RiskCategory::Conservative)
        ->and($scorer->score(riskAnswers('high'))['category'])->toBe(RiskCategory::Aggressive)
        ->and($scorer->score(riskAnswers('high'))['score'])->toBe(32);

    // A client who would sell everything on a 20% fall is capped at Conservative.
    expect($scorer->score(['loss_tolerance' => 'sell_all'] + riskAnswers('high'))['category'])->toBe(RiskCategory::Conservative);
});

it('requires an OTP when mobile verification is enabled', function () {
    config(['ra.mobile_otp.driver' => 'log']);
    $codes = [];
    \Illuminate\Support\Facades\Log::listen(function ($e) use (&$codes) {
        if (preg_match('/Mobile OTP for \d+: (\d{6})/', $e->message, $m)) {
            $codes[] = $m[1];
        }
    });

    $user = User::factory()->create();
    $this->actingAs($user)->post(route('onboarding.profile.save'), [
        'name' => 'Asha Verma', 'mobile' => '9876543210', 'dob' => '1990-05-01', 'address' => '12 MG Road, Bengaluru 560001',
    ])->assertRedirect(route('onboarding.profile'));

    expect(app(OnboardingService::class)->isStepComplete($user->fresh(), 'profile'))->toBeFalse()
        ->and($codes)->toHaveCount(1);

    $this->post(route('onboarding.otp.verify'), ['otp' => '000000'])->assertSessionHasErrors('otp');
    $this->post(route('onboarding.otp.verify'), ['otp' => $codes[0]])->assertRedirect(route('onboarding.kyc'));

    expect($user->fresh()->mobile_verified_at)->not->toBeNull();
});
