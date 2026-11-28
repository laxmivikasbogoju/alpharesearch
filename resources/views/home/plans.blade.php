<section id="plans" class="scroll-mt-24 py-20" aria-labelledby="plans-title">
    <div class="container-site">
        <div class="max-w-2xl">
            <p class="eyebrow">Research Plans</p>
            <h2 id="plans-title" class="section-title mt-2">Choose the research that fits your horizon</h2>
            <p class="mt-4 text-ink-600">Fees shown are the total amount payable{{ $plans->contains(fn ($p) => $p->hasGst()) ? " (inclusive of GST)" : "" }}. They are collected in advance through SEBI's Centralised Fee Collection Mechanism (CeFCoM), never into personal accounts.</p>
        </div>

        <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($plans as $plan)
                <article class="card relative flex flex-col p-6 {{ $plan->is_featured ? 'ring-2 ring-accent-600' : '' }}" aria-labelledby="plan-{{ $plan->id }}-name">
                    @if ($plan->is_featured)
                        <span class="absolute -top-3 left-6 rounded-full bg-accent-700 px-3 py-1 text-xs font-semibold text-white">Most chosen</span>
                    @endif
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-500">{{ $plan->segment_label }}</p>
                    <h3 id="plan-{{ $plan->id }}-name" class="mt-1 font-display text-2xl font-semibold text-ink-900">{{ $plan->name }}</h3>
                    @if ($plan->tagline)
                        <p class="mt-2 text-sm text-ink-600">{{ $plan->tagline }}</p>
                    @endif

                    <div class="mt-5 border-y border-sand-200 py-4">
                        <p class="flex items-baseline gap-1.5">
                            <span class="font-display text-3xl font-semibold text-ink-900">{{ inr($plan->total_fee, 0) }}</span>
                            <span class="text-sm text-ink-500">/ {{ $plan->duration_label }}</span>
                        </p>
                        @if ($plan->hasGst())
                            <p class="mt-1 text-xs text-ink-500">{{ inr($plan->fee) }} + {{ rtrim(rtrim(number_format((float) $plan->gst_percent, 2), '0'), '.') }}% GST ({{ inr($plan->gst_amount) }}) · incl. GST</p>
                        @else
                            <p class="mt-1 text-xs text-ink-500">Total fee payable in advance · no GST charged</p>
                        @endif
                    </div>

                    <ul class="mt-5 flex-1 space-y-2.5 text-sm text-ink-700">
                        @foreach ($plan->features ?? [] as $feature)
                            <li class="flex gap-2"><x-site.icon name="check" class="mt-0.5 h-4 w-4 flex-none text-accent-700" />{{ $feature }}</li>
                        @endforeach
                    </ul>

                    <a href="{{ route('subscribe', $plan) }}" class="{{ $plan->is_featured ? 'btn-primary' : 'btn-dark' }} mt-6 w-full py-3">
                        Subscribe <span class="sr-only">to {{ $plan->name }}</span>
                        <x-site.icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </article>
            @empty
                <p class="text-ink-500">Plans will be published shortly.</p>
            @endforelse
        </div>

        {{-- Investor protection strip --}}
        <div class="mt-14 rounded-3xl bg-ink-950 p-6 text-ink-100 sm:p-8">
            <p class="text-sm font-semibold text-accent-300">Investor protection: every client goes through</p>
            <ol class="mt-5 grid gap-6 sm:grid-cols-3">
                @foreach ([
                    ['id-card', 'KYC via KRA', 'Your KYC is verified with a SEBI-registered KYC Registration Agency before any research is shared.'],
                    ['scale', 'Risk profiling', 'A short questionnaire sets your risk category so the research you receive matches your suitability.'],
                    ['shield-check', 'No guaranteed returns', 'We never promise assured returns or profit-sharing. You decide on and execute your own trades.'],
                ] as $i => [$icon, $title, $text])
                    <li class="flex gap-4">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-accent-700/30 font-display text-lg font-semibold text-accent-200" aria-hidden="true">{{ $i + 1 }}</span>
                        <div>
                            <p class="flex items-center gap-2 font-semibold text-white"><x-site.icon :name="$icon" class="h-4 w-4 text-accent-300" />{{ $title }}</p>
                            <p class="mt-1 text-sm leading-relaxed text-ink-300">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
