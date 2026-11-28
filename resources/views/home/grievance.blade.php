@php $reg = config('ra.regulator'); @endphp
<section id="compliance" class="scroll-mt-24 py-20" aria-labelledby="grievance-title">
    <div class="container-site">
        <div class="max-w-2xl">
            <p class="eyebrow">Compliance &amp; Grievance Desk</p>
            <h2 id="grievance-title" class="section-title mt-2">If something isn't right, here's how we fix it</h2>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-12">
            <div class="card p-6 lg:col-span-5">
                <h3 class="font-display text-xl font-semibold text-ink-900">Raising a grievance</h3>
                <ol class="mt-4 space-y-4 text-sm text-ink-700">
                    <li class="flex gap-3">
                        <x-site.icon name="mail" class="mt-0.5 h-5 w-5 flex-none text-accent-700" />
                        <span>Email <a href="mailto:{{ ra_setting('grievance_officer.email') }}" class="font-semibold text-accent-700 underline underline-offset-2">{{ ra_setting('grievance_officer.email') }}</a> or raise a ticket from your client dashboard, with your name, registered email and details of the issue.</span>
                    </li>
                    <li class="flex gap-3">
                        <x-site.icon name="clock" class="mt-0.5 h-5 w-5 flex-none text-accent-700" />
                        <span>We acknowledge your complaint within <strong>{{ ra_setting('grievance.acknowledge_within_days') }} days</strong> and aim to resolve it within <strong>{{ ra_setting('grievance.resolve_within_days') }} days</strong> of receipt.</span>
                    </li>
                    <li class="flex gap-3">
                        <x-site.icon name="user" class="mt-0.5 h-5 w-5 flex-none text-accent-700" />
                        <span>Grievance Officer: <strong>{{ ra_setting('grievance_officer.name') }}</strong></span>
                    </li>
                </ol>
            </div>

            <div class="lg:col-span-7">
                <h3 class="sr-only">Escalation levels</h3>
                <ol class="grid gap-4 sm:grid-cols-3">
                    @foreach ([
                        ['Level 1', 'RA Grievance Officer', 'Write to our grievance officer. Most issues are resolved here.', 'mailto:'.ra_setting('grievance_officer.email'), ra_setting('grievance_officer.email')],
                        ['Level 2', 'SEBI SCORES', 'Not satisfied with our response? Lodge your complaint on SEBI SCORES.', $reg['scores_url'], 'scores.sebi.gov.in'],
                        ['Level 3', 'SMART ODR', 'If still unresolved, start online conciliation or arbitration through SMART ODR.', $reg['smart_odr_url'], 'smartodr.in'],
                    ] as [$level, $title, $text, $href, $linkText])
                        <li class="card flex flex-col p-5">
                            <span class="text-xs font-semibold uppercase tracking-wider text-accent-700">{{ $level }}</span>
                            <span class="mt-1 font-semibold text-ink-900">{{ $title }}</span>
                            <span class="mt-2 flex-1 text-sm text-ink-600">{{ $text }}</span>
                            <a href="{{ $href }}" @if (! str_starts_with($href, 'mailto:')) target="_blank" rel="noopener noreferrer" @endif
                               class="mt-4 inline-flex items-center gap-1 [overflow-wrap:anywhere] text-sm font-semibold text-accent-700 hover:underline">
                                {{ $linkText }} @unless (str_starts_with($href, 'mailto:'))<x-site.icon name="external" class="h-3.5 w-3.5 flex-none" /><span class="sr-only">(opens in a new tab)</span>@endunless
                            </a>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <a href="{{ $reg['sebi_investor_url'] }}" target="_blank" rel="noopener noreferrer" class="card flex items-center gap-3 p-4 text-sm font-medium text-ink-800 hover:border-accent-300">
                        <x-site.icon name="building" class="h-5 w-5 text-ink-500" /> SEBI Investor Website <x-site.icon name="external" class="ml-auto h-4 w-4 text-ink-400" />
                    </a>
                    <a href="{{ $reg['cybercrime_url'] }}" target="_blank" rel="noopener noreferrer" class="card flex items-center gap-3 p-4 text-sm font-medium text-ink-800 hover:border-accent-300">
                        <x-site.icon name="alert" class="h-5 w-5 text-ink-500" /> Report cyber fraud: National Cyber Crime Portal · {{ $reg['cybercrime_helpline'] }} <x-site.icon name="external" class="ml-auto h-4 w-4 flex-none text-ink-400" />
                    </a>
                </div>

                <div class="mt-4 flex gap-3 rounded-2xl border border-sand-300 bg-sand/60 p-4 text-sm">
                    <x-site.icon name="check-circle" class="mt-0.5 h-5 w-5 flex-none text-accent-700" />
                    <p><span class="font-semibold text-ink-900">Annual compliance audit: </span><span class="text-ink-700">{{ ra_setting('audit_status') }}</span></p>
                </div>
            </div>
        </div>
    </div>
</section>
