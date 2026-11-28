<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm text-ink-500">Welcome back,</p>
                <h1 class="font-display text-3xl font-semibold text-ink-900">{{ $user->name }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <a href="{{ route('subscriptions.index') }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold ring-1 {{ $summary->pillClasses() }}">
                    <span class="h-2 w-2 rounded-full bg-current opacity-70" aria-hidden="true"></span>
                    <span><span class="sr-only">Subscription status: </span>{{ $summary->label }}</span>
                </a>
                <a href="{{ route('profile.kyc') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 font-medium text-ink-700 ring-1 ring-sand-300">
                    <x-site.icon name="scale" class="h-4 w-4" /> Risk profile: {{ $user->risk_category?->getLabel() ?? 'Not assessed' }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="container-site py-8">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-accent-200 bg-accent-50 px-4 py-3 text-sm text-accent-900" role="status">{{ session('status') }}</div>
        @endif

        @unless ($onboardingComplete)
            <div class="card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-ink-900">Finish your onboarding</p>
                    <p class="mt-1 text-sm text-ink-600">Complete KYC, your risk profile and agreements to subscribe to research.</p>
                </div>
                <a href="{{ route('onboarding.index') }}" class="btn-primary">Continue onboarding</a>
            </div>
        @endunless

        @if ($pendingPayments > 0)
            <div class="mb-6 flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <x-site.icon name="clock" class="h-5 w-5 flex-none" />
                You have {{ $pendingPayments }} payment{{ $pendingPayments > 1 ? 's' : '' }} awaiting verification. <a href="{{ route('payments.index') }}" class="font-semibold underline">View</a>
            </div>
        @endif

        @if ($summary->state === 'expiring')
            <div class="mb-6 flex flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                <span>Your access ends in {{ $summary->daysRemaining }} {{ str('day')->plural($summary->daysRemaining) }}. Renew to avoid interruption.</span>
                <a href="{{ route('plans.index') }}" class="btn-dark py-2">Renew</a>
            </div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="font-display text-2xl font-semibold text-ink-900">Research recommendations</h2>
                @if ($summary->hasAccess())
                    <p class="mt-1 text-sm text-ink-500">Your plans: {{ $summary->active->pluck('plan.name')->unique()->join(', ') }}</p>
                @endif
            </div>
        </div>

        @if ($summary->hasAccess())
            <form method="GET" action="{{ route('dashboard') }}" class="card mt-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end" aria-label="Filter recommendations">
                <div>
                    <label for="f-status" class="field-label text-xs">Status</label>
                    <select id="f-status" name="status" class="field-input py-1.5 text-sm">
                        <option value="">All</option>
                        @foreach (\App\Enums\RecommendationStatus::options() as $v => $l)
                            <option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-segment" class="field-label text-xs">Segment</label>
                    <select id="f-segment" name="segment" class="field-input py-1.5 text-sm">
                        <option value="">All</option>
                        @foreach ($segments as $v => $l)
                            <option value="{{ $v }}" @selected(($filters['segment'] ?? '') === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-from" class="field-label text-xs">From</label>
                    <input id="f-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="field-input py-1.5 text-sm">
                </div>
                <div>
                    <label for="f-to" class="field-label text-xs">To</label>
                    <input id="f-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="field-input py-1.5 text-sm">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-dark flex-1 py-2">Apply</button>
                    @if (array_filter($filters))
                        <a href="{{ route('dashboard') }}" class="btn-outline py-2">Clear</a>
                    @endif
                </div>
                @if ($errors->any())
                    <p class="field-error sm:col-span-2 lg:col-span-5">{{ $errors->first() }}</p>
                @endif
            </form>

            <div class="mt-6 space-y-5">
                @forelse ($recommendations as $rec)
                    <x-research.card :rec="$rec" :user="$user" />
                @empty
                    <div class="card p-10 text-center text-ink-500">No recommendations match these filters yet.</div>
                @endforelse
            </div>
            <div class="mt-6">{{ $recommendations->links() }}</div>
        @else
            <div class="mt-6">
                <x-research.locked :state="$summary->state" />
            </div>
        @endif
    </div>
</x-app-layout>
