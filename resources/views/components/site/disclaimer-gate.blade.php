{{--
    Blocking investor-disclaimer modal. Rendered visible server-side so it also works without JS.
    It cannot be dismissed with Escape or a backdrop click — only by acknowledging.
--}}
<div x-data="disclaimerGate(true)" x-show="open" x-trap.noscroll.inert="open"
     class="fixed inset-0 z-50 flex items-end justify-center bg-ink-950/70 p-0 backdrop-blur-sm sm:items-center sm:p-6"
     role="dialog" aria-modal="true" aria-labelledby="disclaimer-title" aria-describedby="disclaimer-body">
    <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-t-3xl bg-canvas shadow-2xl sm:rounded-3xl">
        <div class="border-b border-sand-300/70 px-6 pb-4 pt-6 sm:px-8">
            <p class="eyebrow">Before you continue</p>
            <h2 id="disclaimer-title" class="mt-1 font-display text-2xl font-semibold text-ink-900">Investor Disclaimer</h2>
        </div>

        <div id="disclaimer-body" class="space-y-3 px-6 py-5 text-[0.95rem] leading-relaxed text-ink-700 sm:px-8">
            <p class="flex gap-3">
                <x-site.icon name="alert" class="mt-0.5 h-5 w-5 flex-none text-amber-600" />
                <span><strong class="text-ink-900">Investment in securities market are subject to market risks.</strong> Read all the related documents carefully before investing.</span>
            </p>
            <p class="flex gap-3">
                <x-site.icon name="shield-check" class="mt-0.5 h-5 w-5 flex-none text-accent-700" />
                <span>Registration granted by SEBI, enlistment as RA with Exchange and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.</span>
            </p>
            <p class="flex gap-3">
                <x-site.icon name="x" class="mt-0.5 h-5 w-5 flex-none text-red-700" />
                <span><strong class="text-ink-900">No assured or guaranteed returns.</strong> {{ ra_setting('brand') }} does not offer profit-sharing, does not trade on your behalf and never asks for your trading, demat or bank login details.</span>
            </p>
            <p class="flex gap-3">
                <x-site.icon name="chart-bar" class="mt-0.5 h-5 w-5 flex-none text-ink-500" />
                <span><strong class="text-ink-900">Risk in derivatives:</strong> {{ config('ra.regulator.fno_study_line') }}</span>
            </p>
            <p class="text-sm text-ink-500">
                Research on this website is meant for clients who have completed KYC and risk profiling. Past performance is not indicative of future results.
                Read our <a href="{{ route('pages.disclaimer') }}" class="font-medium text-accent-700 underline underline-offset-2">full disclaimer</a>.
            </p>
        </div>

        <form method="POST" action="{{ route('disclaimer.acknowledge') }}" @submit.prevent="acknowledge($event)"
              class="flex flex-col-reverse gap-3 border-t border-sand-300/70 bg-sand/60 px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            @csrf
            <p class="text-xs text-ink-500">Your acknowledgement is recorded (anonymous ID, IP address and time) and remembered for 30 days.</p>
            <button type="submit" class="btn-primary whitespace-nowrap px-6 py-3" :disabled="submitting" x-init="$nextTick(() => $el.focus())">
                I Acknowledge &amp; Proceed
            </button>
        </form>
    </div>
</div>
