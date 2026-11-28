@php $photo = ra_setting('analyst.photo_url'); @endphp
<section id="about" class="scroll-mt-24 border-y border-sand-300/60 bg-white/60 py-20" aria-labelledby="about-title">
    <div class="container-site grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <div class="mx-auto aspect-[4/5] max-w-xs overflow-hidden rounded-3xl bg-sand ring-1 ring-sand-300">
                @if ($photo)
                    <img src="{{ $photo }}" alt="Portrait of {{ ra_setting('name') }}" class="h-full w-full object-cover" loading="lazy">
                @else
                    <svg viewBox="0 0 160 200" class="h-full w-full" role="img" aria-label="Photo placeholder">
                        <rect width="160" height="200" fill="#f3f0e7" />
                        <circle cx="80" cy="78" r="30" fill="#ddd6c4" />
                        <path d="M28 186c4-34 26-54 52-54s48 20 52 54" fill="#ddd6c4" />
                        <text x="80" y="196" text-anchor="middle" font-size="9" fill="#6b7ca2" font-family="Inter Variable, sans-serif">Photo placeholder</text>
                    </svg>
                @endif
            </div>
        </div>

        <div class="lg:col-span-8">
            <p class="eyebrow">About the Analyst</p>
            <h2 id="about-title" class="section-title mt-2">{{ ra_setting('name') }}</h2>
            <p class="mt-2 text-sm font-medium text-ink-500">{{ ra_setting('analyst.qualifications') }} · {{ ra_setting('analyst.experience') }}</p>
            <p class="mt-5 max-w-prose text-lg leading-relaxed text-ink-600">{{ ra_setting('analyst.bio') }}</p>

            <dl class="mt-8 grid gap-px overflow-hidden rounded-2xl border border-sand-300 bg-sand-300 text-sm sm:grid-cols-2">
                @foreach ([
                    'SEBI Registration No.' => ra_setting('sebi_reg_no'),
                    'BSE Enlistment No.' => ra_setting('bse_enlistment_no'),
                    'Registration type' => ra_setting('type').' Research Analyst',
                    'Validity' => ra_setting('reg_validity'),
                ] as $label => $value)
                    <div class="bg-white px-5 py-4">
                        <dt class="text-ink-500">{{ $label }}</dt>
                        <dd class="mt-0.5 font-semibold text-ink-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-8 rounded-2xl border border-accent-200 bg-accent-50/60 p-5">
                <h3 class="flex items-center gap-2 font-semibold text-accent-900">
                    <x-site.icon name="scale" class="h-5 w-5" /> Independence statement
                </h3>
                <ul class="mt-3 grid gap-2 text-sm text-ink-700 sm:grid-cols-3">
                    <li class="flex gap-2"><x-site.icon name="check" class="mt-0.5 h-4 w-4 flex-none text-accent-700" />No tie-ups with any stock broker</li>
                    <li class="flex gap-2"><x-site.icon name="check" class="mt-0.5 h-4 w-4 flex-none text-accent-700" />We never handle client funds or securities</li>
                    <li class="flex gap-2"><x-site.icon name="check" class="mt-0.5 h-4 w-4 flex-none text-accent-700" />We never trade on a client's behalf</li>
                </ul>
            </div>
        </div>
    </div>
</section>
