<div class="bg-ink-950 text-ink-100">
    <div class="container-site flex flex-col items-center justify-center gap-x-3 gap-y-0.5 py-2 text-center text-[0.72rem] leading-snug sm:flex-row sm:text-xs">
        <span class="inline-flex items-center gap-1.5 font-semibold text-white">
            <x-site.icon name="shield-check" class="h-3.5 w-3.5 text-accent-300" />
            SEBI Registered Research Analyst
        </span>
        <span class="hidden text-ink-400 sm:inline" aria-hidden="true">|</span>
        <span>Reg. No. <strong class="font-semibold text-white">{{ ra_setting('sebi_reg_no') }}</strong></span>
        <span class="hidden text-ink-400 sm:inline" aria-hidden="true">|</span>
        <span>BSE Enlistment No. <strong class="font-semibold text-white">{{ ra_setting('bse_enlistment_no') }}</strong></span>
    </div>
</div>
