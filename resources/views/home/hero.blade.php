@php
    // Abstract, made-up price series for the illustration (not real market data).
    $ohlc = [[42,47,40,45],[45,49,44,48],[48,50,43,44],[44,46,41,42],[42,48,41,47],[47,53,46,52],[52,54,49,50],[50,55,49,54],[54,58,53,57],[57,59,52,53],[53,56,51,55],[55,61,54,60],[60,63,58,59],[59,64,58,63],[63,67,61,66]];
    $w = 520; $h = 300; $pad = 28; $min = 36; $max = 70;
    $step = ($w - $pad * 2) / count($ohlc);
    $y = fn ($v) => round($h - $pad - ($v - $min) / ($max - $min) * ($h - $pad * 2), 1);
    $ma = [];
    foreach ($ohlc as $i => $c) {
        $slice = array_slice($ohlc, max(0, $i - 3), min(4, $i + 1));
        $ma[] = round(($pad + $step * $i + $step / 2)).','.$y(array_sum(array_column($slice, 3)) / count($slice));
    }
@endphp
<section class="relative overflow-hidden" aria-labelledby="hero-title">
    <div class="pointer-events-none absolute inset-x-0 -top-40 -z-10 h-[34rem] bg-[radial-gradient(60%_60%_at_70%_30%,rgba(215,241,236,0.7),transparent)]" aria-hidden="true"></div>

    <div class="container-site grid items-center gap-12 pb-16 pt-12 sm:pt-16 lg:grid-cols-12 lg:pb-24 lg:pt-20">
        <div class="lg:col-span-6">
            <p class="inline-flex flex-wrap items-center gap-x-2 gap-y-1 rounded-full border border-accent-200 bg-white/70 px-3 py-1.5 text-xs font-semibold text-accent-800">
                <x-site.icon name="shield-check" class="h-4 w-4" />
                SEBI Registered · Research Analyst · Verified
                <span class="font-mono font-medium text-ink-600">{{ ra_setting('sebi_reg_no') }}</span>
            </p>

            <h1 id="hero-title" class="mt-6 font-display text-4xl font-semibold leading-[1.08] tracking-tight text-ink-900 sm:text-5xl lg:text-[3.4rem]">
                Research you can read.<br class="hidden sm:block">
                <span class="text-accent-700">Risk you can measure.</span>
            </h1>

            <p class="mt-5 max-w-xl text-lg leading-relaxed text-ink-600">
                Disciplined, process-driven research on Indian equities. Every call comes with a written rationale,
                a defined entry, target and stop-loss, and published follow-ups, all within SEBI's research framework.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('login') }}" class="btn-primary px-6 py-3">
                    <x-site.icon name="login" class="h-4 w-4" /> Client Login
                </a>
                <a href="#plans" class="btn-outline px-6 py-3">View Plans</a>
                @if (ra_setting('whatsapp'))
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', ra_setting('whatsapp')) }}" target="_blank" rel="noopener noreferrer" class="btn-ghost px-4 py-3">
                        <x-site.icon name="chat" class="h-4 w-4" /> Enquire on WhatsApp
                    </a>
                @endif
            </div>

            <ul class="mt-9 grid gap-2.5 text-sm text-ink-600 sm:grid-cols-3 sm:gap-4" aria-label="Key risk reminders">
                <li class="flex items-start gap-2"><x-site.icon name="x" class="mt-0.5 h-4 w-4 flex-none text-red-700" />No guaranteed or assured returns</li>
                <li class="flex items-start gap-2"><x-site.icon name="scale" class="mt-0.5 h-4 w-4 flex-none text-accent-700" />Invest only as per your risk profile</li>
                <li class="flex items-start gap-2"><x-site.icon name="clock" class="mt-0.5 h-4 w-4 flex-none text-ink-500" />Past performance ≠ future results</li>
            </ul>
        </div>

        <figure class="lg:col-span-6">
            <div class="card relative overflow-hidden p-4 sm:p-6">
                <div class="mb-3 flex items-center justify-between text-xs">
                    <span class="font-semibold text-ink-700">Research process: price, trend &amp; risk levels</span>
                    <span class="rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-800 ring-1 ring-amber-200">Illustrative only</span>
                </div>
                <svg viewBox="0 0 {{ $w }} {{ $h }}" class="h-auto w-full" role="img" aria-labelledby="hero-chart-title">
                    <title id="hero-chart-title">Abstract candlestick chart for illustration only. It does not represent any real security or returns.</title>
                    @for ($g = 0; $g <= 4; $g++)
                        <line x1="{{ $pad }}" x2="{{ $w - $pad }}" y1="{{ $pad + $g * ($h - $pad * 2) / 4 }}" y2="{{ $pad + $g * ($h - $pad * 2) / 4 }}" stroke="#ebe6d9" stroke-width="1" />
                    @endfor
                    {{-- stop-loss & target bands --}}
                    <line x1="{{ $pad }}" x2="{{ $w - $pad }}" y1="{{ $y(43) }}" y2="{{ $y(43) }}" stroke="#b91c1c" stroke-width="1.2" stroke-dasharray="5 5" opacity=".6" />
                    <text x="{{ $w - $pad }}" y="{{ $y(43) - 6 }}" text-anchor="end" font-size="11" fill="#991b1b" font-family="Inter Variable, sans-serif">Stop-loss</text>
                    <line x1="{{ $pad }}" x2="{{ $w - $pad }}" y1="{{ $y(65) }}" y2="{{ $y(65) }}" stroke="#1b5f58" stroke-width="1.2" stroke-dasharray="5 5" opacity=".7" />
                    <text x="{{ $pad }}" y="{{ $y(65) - 6 }}" font-size="11" fill="#1b5f58" font-family="Inter Variable, sans-serif">Target zone</text>

                    @foreach ($ohlc as $i => [$o, $hi, $lo, $c])
                        @php $x = $pad + $step * $i + $step / 2; $up = $c >= $o; @endphp
                        <line x1="{{ $x }}" x2="{{ $x }}" y1="{{ $y($hi) }}" y2="{{ $y($lo) }}" stroke="{{ $up ? '#1f776d' : '#64748b' }}" stroke-width="1.5" />
                        <rect x="{{ $x - $step * 0.3 }}" y="{{ $y(max($o, $c)) }}" width="{{ $step * 0.6 }}" height="{{ max(2, abs($y($o) - $y($c))) }}" rx="1.5" fill="{{ $up ? '#2c9487' : '#cbd5e1' }}" />
                    @endforeach
                    <polyline points="{{ implode(' ', $ma) }}" fill="none" stroke="#121b2e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" opacity=".75" />
                </svg>
                <figcaption class="mt-3 text-xs text-ink-500">
                    Illustration of how research levels are documented. Not a real security, not a recommendation, and no indication of future returns.
                </figcaption>
            </div>
        </figure>
    </div>
</section>
