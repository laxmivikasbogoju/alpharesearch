<?php

namespace App\Http\Controllers;

use App\Models\Consent;
use App\Services\OnboardingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "My Profile & KYC": read-only summary; edits happen in the onboarding steps. */
class ClientProfileController extends Controller
{
    public function show(Request $request, OnboardingService $onboarding): View
    {
        $user = $request->user()->load(['latestRiskProfile']);

        return view('profile.kyc', [
            'user' => $user,
            'progress' => $onboarding->progress($user),
            'consents' => $user->consents()->latest('accepted_at')->get(),
            'documents' => Consent::REQUIRED_DOCUMENTS,
            'currentVersions' => $onboarding->currentDocumentVersions(),
        ]);
    }
}
