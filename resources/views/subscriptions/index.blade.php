<x-app-layout>
    <x-slot name="title">My subscription</x-slot>

    <div class="container-site max-w-4xl py-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl font-semibold text-ink-900">My subscription</h1>
                <p class="mt-2">
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold ring-1 {{ $summary->pillClasses() }}">{{ $summary->label }}</span>
                </p>
            </div>
            <a href="{{ route('plans.index') }}" class="btn-primary">{{ $summary->hasAccess() ? 'Renew / add a plan' : 'Subscribe' }}</a>
        </div>

        <div class="mt-8 space-y-4">
            @forelse ($subscriptions as $sub)
                @php
                    $isActive = $sub->isCurrentlyActive();
                    $isUpcoming = $sub->status === \App\Enums\SubscriptionStatus::Active && $sub->starts_at->isFuture();
                    $total = max(1, $sub->starts_at->diffInDays($sub->ends_at));
                    $elapsed = $isActive ? min($total, $sub->starts_at->diffInDays(now())) : ($isUpcoming ? 0 : $total);
                @endphp
                <div class="card p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-ink-900">{{ $sub->plan->name }}</h2>
                            <p class="text-sm text-ink-500">{{ $sub->plan->segment_label }} · {{ $sub->starts_at->format('d M Y') }} to {{ $sub->ends_at->format('d M Y') }}</p>
                        </div>
                        <span @class([
                            'rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1',
                            'bg-accent-50 text-accent-800 ring-accent-200' => $isActive,
                            'bg-sky-50 text-sky-800 ring-sky-200' => $isUpcoming,
                            'bg-sand text-ink-600 ring-sand-300' => ! $isActive && ! $isUpcoming,
                        ])>{{ $isActive ? $sub->daysRemaining().' days left' : ($isUpcoming ? 'Starts '.$sub->starts_at->format('d M Y') : $sub->status->getLabel()) }}</span>
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-sand" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $elapsed }}" aria-label="Subscription period elapsed">
                        <div class="h-full rounded-full {{ $isActive ? 'bg-accent-600' : 'bg-ink-300' }}" style="width: {{ round($elapsed / $total * 100) }}%"></div>
                    </div>
                    @if ($sub->payment)
                        <p class="mt-3 text-xs text-ink-500">
                            Payment {{ $sub->payment->reference_id }}
                            @if ($sub->payment->invoice_no) · <a href="{{ route('payments.invoice', $sub->payment) }}" class="text-accent-700 underline">Invoice {{ $sub->payment->invoice_no }}</a>@endif
                        </p>
                    @endif
                </div>
            @empty
                <div class="card p-10 text-center">
                    <p class="text-ink-600">You don't have a subscription yet.</p>
                    <a href="{{ route('plans.index') }}" class="btn-primary mt-4">View plans</a>
                </div>
            @endforelse
        </div>

        <p class="mt-6 text-xs text-ink-500">To stop the service early and request a pro-rata refund, see our <a href="{{ route('pages.refund-policy') }}" class="underline">Refund Policy</a>.</p>
    </div>
</x-app-layout>
