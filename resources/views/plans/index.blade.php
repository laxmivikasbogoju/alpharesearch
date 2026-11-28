<x-app-layout>
    <x-slot name="title">Research plans</x-slot>

    <div class="container-site py-10">
        <h1 class="font-display text-3xl font-semibold text-ink-900">Research plans</h1>
        <p class="mt-2 max-w-2xl text-ink-600">Fees are paid in advance through CeFCoM. Your subscription starts on the day we verify your payment.</p>

        @unless ($canPay)
            <div class="mt-6 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                <span>Complete onboarding{{ config('ra.kra.require_verified_before_payment') ? ' and KYC verification' : '' }} before subscribing.</span>
                <a href="{{ route('onboarding.index', ['overview' => 1]) }}" class="btn-dark py-2">View onboarding status</a>
            </div>
        @endunless

        <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <article class="card flex flex-col p-6">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-500">{{ $plan->segment_label }}</p>
                    <h2 class="mt-1 font-display text-2xl font-semibold text-ink-900">{{ $plan->name }}</h2>
                    <p class="mt-3 font-display text-3xl font-semibold text-ink-900">{{ inr($plan->total_fee, 0) }} <span class="font-sans text-sm font-normal text-ink-500">/ {{ $plan->duration_label }}</span></p>
                    <ul class="mt-4 flex-1 space-y-2 text-sm text-ink-700">
                        @foreach ($plan->features ?? [] as $f)
                            <li class="flex gap-2"><x-site.icon name="check" class="mt-0.5 h-4 w-4 flex-none text-accent-700" />{{ $f }}</li>
                        @endforeach
                    </ul>

                    @unless ($plan->isSuitableFor($user))
                        <p class="mt-4 flex gap-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-900">
                            <x-site.icon name="alert" class="h-4 w-4 flex-none" />
                            This plan is designed for a {{ $plan->min_risk_category->getLabel() }} risk profile. Yours is {{ $user->risk_category?->getLabel() ?? 'not yet assessed' }}.
                        </p>
                    @endunless

                    <div class="mt-5">
                        @if (in_array($plan->id, $pendingPlanIds))
                            <a href="{{ route('payments.index') }}" class="btn-outline w-full">Payment pending verification</a>
                        @elseif ($canPay)
                            <a href="{{ route('checkout.show', $plan) }}" class="btn-primary w-full">
                                {{ in_array($plan->id, $activePlanIds) ? 'Renew / extend' : 'Subscribe' }} <x-site.icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        @else
                            <button type="button" class="btn-outline w-full" disabled>Subscribe</button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</x-app-layout>
