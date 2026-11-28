{{-- Mandatory disclosure printed under every recommendation. --}}
<div {{ $attributes->merge(['class' => 'border-t border-sand-200 bg-sand/40 px-5 py-3 text-[0.7rem] leading-relaxed text-ink-500 sm:px-6']) }}>
    <strong class="text-ink-600">Disclosure:</strong>
    Research by {{ ra_setting('name') }}, SEBI Registered Research Analyst (Reg. No. {{ ra_setting('sebi_reg_no') }}, BSE Enlistment No. {{ ra_setting('bse_enlistment_no') }}).
    {{ ra_setting('recommendation_disclosure_note') }}
    Investment in securities market are subject to market risks. Read all the related documents carefully before investing.
    Registration granted by SEBI, enlistment as RA with Exchange and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.
    Past performance is not indicative of future results. This research is for the subscriber's personal use only and must not be shared.
</div>
