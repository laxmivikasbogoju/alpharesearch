@php
    $reg = config('ra.regulator');
    $local = $reg['sebi_local_office'];
    $nismUrl = config('ra.analyst.nism_certificate_url');
    $link = 'underline underline-offset-2 hover:text-white';
    $raName = trim(config('ra.name_prefix', '').' '.ra_setting('name'));
    $social = array_filter([
        'X (Twitter)' => ra_setting('social.x'),
        'LinkedIn' => ra_setting('social.linkedin'),
        'YouTube' => ra_setting('social.youtube'),
        'Instagram' => ra_setting('social.instagram'),
        'Telegram' => ra_setting('telegram_url'),
    ]);
    $regLinks = [
        'Standard Disclosures' => route('pages.disclosures'),
        'Investor Charter' => route('pages.investor-charter'),
        'Terms of Usage' => route('pages.terms'),
        'Disclaimer' => route('pages.disclaimer'),
        'Privacy Policy' => route('pages.privacy'),
        'Refund Policy' => route('pages.refund-policy'),
        'MITC' => route('pages.mitc'),
        'Complaints Status' => route('pages.complaints'),
    ];
@endphp
<footer class="mt-24 bg-ink-950 text-ink-200" aria-labelledby="footer-heading">
    <h2 id="footer-heading" class="sr-only">Footer</h2>

    <div class="container-site grid gap-10 py-14 md:grid-cols-12">
        <div class="md:col-span-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <x-site.logo />
                <span class="font-display text-xl font-semibold text-white">{{ ra_setting('brand') }}</span>
            </a>
            <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink-300">
                Independent, documented research from {{ ra_setting('name') }}, a SEBI Registered Research Analyst.
                We do not handle client funds or securities and do not execute trades.
            </p>
            <dl class="mt-5 space-y-1 text-sm">
                <div><dt class="inline text-ink-400">SEBI Reg. No.:</dt> <dd class="inline font-semibold text-white">{{ ra_setting('sebi_reg_no') }}</dd></div>
                <div><dt class="inline text-ink-400">BSE Enlistment No.:</dt> <dd class="inline font-semibold text-white">{{ ra_setting('bse_enlistment_no') }}</dd></div>
                <div><dt class="inline text-ink-400">Validity:</dt> <dd class="inline text-ink-200">{{ ra_setting('reg_validity') }}</dd></div>
            </dl>
            @if ($social)
                <ul class="mt-5 flex flex-wrap gap-2" aria-label="Social media">
                    @foreach ($social as $label => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-block rounded-full border border-ink-700 px-3 py-1 text-xs text-ink-200 hover:border-ink-400 hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <nav class="md:col-span-3" aria-label="Regulatory">
            <h3 class="text-sm font-semibold text-white">Regulatory</h3>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($regLinks as $label => $url)
                    <li><a href="{{ $url }}" class="text-ink-300 hover:text-white">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="md:col-span-5">
            <h3 class="text-sm font-semibold text-white">Grievance &amp; investor resources</h3>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="{{ $reg['scores_url'] }}" target="_blank" rel="noopener noreferrer" class="text-ink-300 hover:text-white">SEBI SCORES: lodge a complaint ↗</a></li>
                <li><a href="{{ $reg['smart_odr_url'] }}" target="_blank" rel="noopener noreferrer" class="text-ink-300 hover:text-white">SMART ODR: online dispute resolution ↗</a></li>
                <li><a href="{{ $reg['sebi_investor_url'] }}" target="_blank" rel="noopener noreferrer" class="text-ink-300 hover:text-white">SEBI Investor Website ↗</a></li>
                <li><a href="{{ $reg['cybercrime_url'] }}" target="_blank" rel="noopener noreferrer" class="text-ink-300 hover:text-white">National Cyber Crime Portal ↗</a> <span class="text-ink-400">(helpline {{ $reg['cybercrime_helpline'] }})</span></li>
            </ul>
            <div class="mt-5 space-y-3 rounded-xl border border-ink-800 bg-ink-900/60 p-4 text-xs leading-relaxed text-ink-300">
                <div>
                    <p class="font-semibold text-ink-100">SEBI Office Details</p>
                    <p class="mt-1">{{ $reg['sebi_address'] }}</p>
                </div>
                <div>
                    <p class="font-semibold text-ink-100">SEBI Local Office Details</p>
                    <p class="mt-1">{{ $local['address'] }}</p>
                </div>
                <div>
                    <p class="font-semibold text-ink-100">Contact</p>
                    <p class="mt-1">
                        Tel. Board: <a href="tel:{{ preg_replace('/[^\d+]/', '', $local['tel']) }}" class="{{ $link }}">{{ $local['tel'] }}</a>
                        · E-mail: <a href="mailto:{{ $local['email'] }}" class="{{ $link }}">{{ $local['email'] }}</a>
                    </p>
                    <p class="mt-1">
                        Tel: @foreach ($reg['sebi_tel'] as $tel)<a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" class="{{ $link }}">{{ $tel }}</a>@if (! $loop->last) / @endif @endforeach
                        · Fax: {{ $reg['sebi_fax'] }}
                        · E-mail: <a href="mailto:{{ $reg['sebi_email'] }}" class="{{ $link }}">{{ $reg['sebi_email'] }}</a>
                    </p>
                    <p class="mt-1">
                        Toll Free Investor Helpline: @foreach ($reg['sebi_toll_free'] as $tf)<a href="tel:{{ preg_replace('/\D/', '', $tf) }}" class="font-semibold text-ink-100 {{ $link }}">{{ $tf }}</a>@if (! $loop->last) / @endif @endforeach
                    </p>
                    <p class="mt-2 flex flex-wrap gap-x-2 gap-y-1">
                        <a href="{{ $reg['scores_url'] }}" target="_blank" rel="noopener noreferrer" class="{{ $link }}">SEBI SCORES<span class="sr-only"> (opens in a new tab)</span></a>
                        <span aria-hidden="true">|</span>
                        <a href="{{ $reg['smart_odr_url'] }}" target="_blank" rel="noopener noreferrer" class="{{ $link }}">SMART ODR<span class="sr-only"> (opens in a new tab)</span></a>
                        @if ($nismUrl)
                            <span aria-hidden="true">|</span>
                            <a href="{{ $nismUrl }}" target="_blank" rel="noopener noreferrer" class="{{ $link }}">NISM Certificate<span class="sr-only"> (opens in a new tab)</span></a>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="border-t border-ink-800">
        <div class="container-site space-y-3 py-8 text-xs leading-relaxed text-ink-400">
            <p><strong class="text-ink-100">Attention Investor:</strong> <span class="text-ink-200">Investment in securities market are subject to market risks. Read all the related documents carefully before investing.</span></p>
            <p class="text-ink-200">{{ $raName }} – SEBI Registered {{ ra_setting('type') }} Research Analyst · Registration No.: <strong class="text-white">{{ ra_setting('sebi_reg_no') }}</strong></p>
            <p>Registration granted by SEBI, enlistment as RA with Exchange and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.</p>
            <p>{{ $reg['fno_study_line'] }} The securities quoted, if any, are for illustration only and are not recommendatory.</p>
            <p class="flex flex-col gap-1 pt-2 sm:flex-row sm:justify-between">
                <span>© {{ now()->year }} {{ ra_setting('brand') }}. All rights reserved.</span>
                <span>v{{ config('ra.version') }}</span>
            </p>
        </div>
    </div>
</footer>
