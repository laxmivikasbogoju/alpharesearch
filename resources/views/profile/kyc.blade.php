<x-app-layout>
    <x-slot name="title">My profile &amp; KYC</x-slot>

    <div class="container-site max-w-4xl py-10">
        <h1 class="font-display text-3xl font-semibold text-ink-900">My profile &amp; KYC</h1>

        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <section class="card p-6" aria-labelledby="pd-title">
                <div class="flex items-center justify-between">
                    <h2 id="pd-title" class="font-semibold text-ink-900">Personal details</h2>
                    <a href="{{ route('onboarding.profile') }}" class="text-sm font-medium text-accent-700 underline">Edit</a>
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-ink-500">Name (as per PAN)</dt><dd class="text-ink-900">{{ $user->name }}</dd></div>
                    <div><dt class="text-ink-500">Email</dt><dd class="text-ink-900">{{ $user->email }}</dd></div>
                    <div><dt class="text-ink-500">Mobile</dt><dd class="text-ink-900">{{ $user->mobile ?: '—' }} @if ($user->mobile_verified_at)<span class="text-xs text-accent-700">(verified)</span>@endif</dd></div>
                    <div><dt class="text-ink-500">Date of birth</dt><dd class="text-ink-900">{{ $user->dob ? \Illuminate\Support\Carbon::parse($user->dob)->format('d M Y') : '—' }}</dd></div>
                    <div><dt class="text-ink-500">Address</dt><dd class="text-ink-900">{{ $user->address ?: '—' }}</dd></div>
                </dl>
            </section>

            <section class="card p-6" aria-labelledby="kyc-title">
                <div class="flex items-center justify-between">
                    <h2 id="kyc-title" class="font-semibold text-ink-900">KYC via KRA</h2>
                    @unless ($user->isKycVerified())
                        <a href="{{ route('onboarding.kyc') }}" class="text-sm font-medium text-accent-700 underline">Update</a>
                    @endunless
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-ink-500">PAN</dt><dd class="font-mono text-ink-900">{{ $user->masked_pan ?? 'Not submitted' }}</dd></div>
                    <div><dt class="text-ink-500">KRA status</dt><dd class="font-semibold text-ink-900">{{ $user->hasSubmittedKyc() ? $user->kra_status->getLabel() : 'Not submitted' }}</dd></div>
                    @if ($user->kra_checked_at)
                        <div><dt class="text-ink-500">Checked on</dt><dd class="text-ink-900">{{ $user->kra_checked_at->format('d M Y') }}</dd></div>
                    @endif
                    @if ($user->kra_remarks)
                        <div><dt class="text-ink-500">Remarks</dt><dd class="text-ink-900">{{ $user->kra_remarks }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="card p-6" aria-labelledby="risk-title">
                <div class="flex items-center justify-between">
                    <h2 id="risk-title" class="font-semibold text-ink-900">Risk profile</h2>
                    <a href="{{ route('onboarding.risk') }}" class="text-sm font-medium text-accent-700 underline">Retake</a>
                </div>
                <p class="mt-4 font-display text-2xl font-semibold text-ink-900">{{ $user->risk_category?->getLabel() ?? 'Not assessed' }}</p>
                @if ($user->latestRiskProfile)
                    <p class="mt-1 text-sm text-ink-500">Score {{ $user->latestRiskProfile->score }} · assessed {{ $user->latestRiskProfile->created_at->format('d M Y') }} · questionnaire {{ $user->latestRiskProfile->questionnaire_version }}</p>
                @endif
            </section>

            <section class="card p-6" aria-labelledby="ob-title">
                <h2 id="ob-title" class="font-semibold text-ink-900">Onboarding</h2>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach (\App\Services\OnboardingService::STEPS as $key => $label)
                        <li class="flex items-center gap-2">
                            <x-site.icon :name="$progress[$key] ? 'check-circle' : 'clock'" class="h-5 w-5 {{ $progress[$key] ? 'text-accent-700' : 'text-ink-400' }}" />
                            {{ $label }}
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <section class="card mt-6 overflow-x-auto" aria-labelledby="consent-title">
            <h2 id="consent-title" class="px-6 pt-5 font-semibold text-ink-900">Agreements accepted</h2>
            <table class="table-compact mt-3">
                <thead><tr><th scope="col">Document</th><th scope="col">Version</th><th scope="col">Accepted</th><th scope="col">IP address</th></tr></thead>
                <tbody>
                    @forelse ($consents as $c)
                        <tr>
                            <td>{{ $documents[$c->document] ?? $c->document }}</td>
                            <td>{{ $c->version }} @if (($currentVersions[$c->document] ?? null) !== $c->version)<span class="text-xs text-amber-700">(superseded)</span>@endif</td>
                            <td>{{ $c->accepted_at->format('d M Y, h:i A') }}</td>
                            <td>{{ $c->ip ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-ink-500">No agreements accepted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <p class="mt-6 text-sm text-ink-600">Change your email or password in <a href="{{ route('profile.edit') }}" class="text-accent-700 underline">Account settings</a>.</p>
    </div>
</x-app-layout>
