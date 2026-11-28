{{-- Placeholder: the full client dashboard (subscription, recommendations, payments, complaints) arrives in Phase 5. --}}
<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <div class="container-site py-10">
        <h1 class="font-display text-3xl font-semibold text-ink-900">Welcome, {{ Auth::user()->name }}</h1>

        @if (session('status'))
            <div class="mt-5 rounded-lg border border-accent-200 bg-accent-50 px-4 py-3 text-sm text-accent-900" role="status">{{ session('status') }}</div>
        @endif

        @unless ($onboardingComplete)
            <div class="card mt-6 flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-ink-900">Finish your onboarding</p>
                    <p class="mt-1 text-sm text-ink-600">Complete KYC, your risk profile and agreements to subscribe to research.</p>
                </div>
                <a href="{{ route('onboarding.index') }}" class="btn-primary">Continue onboarding</a>
            </div>
        @else
            <div class="card mt-6 p-6">
                <p class="text-sm text-ink-600">Your research dashboard will appear here.</p>
            </div>
        @endunless
    </div>
</x-app-layout>
