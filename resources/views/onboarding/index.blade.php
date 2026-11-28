<x-onboarding.shell step="" :steps="\App\Services\OnboardingService::STEPS" :progress="$progress" title="Your onboarding"
    intro="SEBI requires these steps before we can offer research services to you.">

    <ul class="divide-y divide-sand-200">
        @foreach (\App\Services\OnboardingService::STEPS as $key => $label)
            <li class="flex items-center justify-between gap-4 py-3">
                <span class="flex items-center gap-3 text-sm">
                    @if ($progress[$key])
                        <x-site.icon name="check-circle" class="h-5 w-5 text-accent-700" />
                    @else
                        <x-site.icon name="clock" class="h-5 w-5 text-ink-400" />
                    @endif
                    <span class="font-medium text-ink-900">{{ $label }}</span>
                    @if ($key === 'kyc' && $user->hasSubmittedKyc())
                        <span class="rounded-full bg-sand px-2 py-0.5 text-xs text-ink-600">{{ $user->kra_status->getLabel() }}</span>
                    @endif
                    @if ($key === 'risk' && $user->risk_category)
                        <span class="rounded-full bg-sand px-2 py-0.5 text-xs text-ink-600">{{ $user->risk_category->getLabel() }}</span>
                    @endif
                </span>
                <a href="{{ route('onboarding.'.$key) }}" class="text-sm font-medium text-accent-700 underline">{{ $progress[$key] ? 'Review' : 'Start' }}</a>
            </li>
        @endforeach
    </ul>

    <div class="mt-6 border-t border-sand-200 pt-6">
        @if ($next)
            <a href="{{ route('onboarding.'.$next) }}" class="btn-primary">Continue: {{ \App\Services\OnboardingService::STEPS[$next] }} <x-site.icon name="arrow-right" class="h-4 w-4" /></a>
        @elseif ($canPay)
            @php $intended = $intendedPlanId ? \App\Models\Plan::active()->find($intendedPlanId) : null; @endphp
            @if ($intended)
                <p class="text-sm text-ink-700">You're all set. Continue to pay for the plan you chose.</p>
                <a href="{{ route('checkout.show', $intended) }}" class="btn-primary mt-4">Continue to {{ $intended->name }} <x-site.icon name="arrow-right" class="h-4 w-4" /></a>
            @else
                <p class="text-sm text-ink-700">You're all set. Choose a research plan to subscribe.</p>
                <a href="{{ route('plans.index') }}" class="btn-primary mt-4">View research plans <x-site.icon name="arrow-right" class="h-4 w-4" /></a>
            @endif
        @else
            <p class="flex gap-2 text-sm text-ink-700">
                <x-site.icon name="clock" class="h-5 w-5 flex-none text-amber-600" />
                Onboarding is complete. Your KYC is being verified with the KRA; you can pay for a plan as soon as it's verified. We'll email you.
            </p>
        @endif
    </div>
</x-onboarding.shell>
