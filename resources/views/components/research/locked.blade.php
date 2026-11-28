@props(['state'])
{{-- Locked state for non-subscribers. The blurred cards are static placeholders: no real research is sent to the browser. --}}
<div class="relative">
    <div class="pointer-events-none select-none space-y-4 blur-[6px]" aria-hidden="true">
        @foreach (['XXXXXXX', 'XXXXX', 'XXXXXXXXX'] as $placeholder)
            <div class="card p-6">
                <div class="flex items-center gap-3">
                    <span class="rounded-md bg-accent-700 px-2.5 py-1 text-xs font-bold text-white">BUY</span>
                    <span class="font-display text-xl font-semibold text-ink-900">{{ $placeholder }}</span>
                </div>
                <div class="mt-5 grid grid-cols-5 gap-2">
                    @for ($i = 0; $i < 5; $i++)
                        <div class="h-12 rounded-lg bg-sand"></div>
                    @endfor
                </div>
                <div class="mt-4 h-3 w-3/4 rounded bg-sand"></div>
                <div class="mt-2 h-3 w-1/2 rounded bg-sand"></div>
            </div>
        @endforeach
    </div>

    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="card max-w-md p-8 text-center shadow-xl">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-ink-900 text-white"><x-site.icon name="lock" class="h-6 w-6" /></span>
            <h2 class="mt-4 font-display text-2xl font-semibold text-ink-900">{{ $state === 'expired' ? 'Your subscription has expired' : 'Subscribe to view research' }}</h2>
            <p class="mt-2 text-sm text-ink-600">
                {{ $state === 'expired'
                    ? 'Renew your plan to see current recommendations, follow-ups and research reports.'
                    : 'Recommendations, follow-up updates and research reports are available to clients with an active subscription.' }}
            </p>
            <a href="{{ route('plans.index') }}" class="btn-primary mt-5">{{ $state === 'expired' ? 'Renew now' : 'View plans' }} <x-site.icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
    </div>
</div>
