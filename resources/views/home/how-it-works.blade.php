<section class="border-y border-sand-300/60 bg-sand/50 py-20" aria-labelledby="how-title">
    <div class="container-site">
        <p class="eyebrow">How it works</p>
        <h2 id="how-title" class="section-title mt-2">From sign-up to research in four steps</h2>

        <ol class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['user', 'Register', 'Create your account with your email and mobile number, then verify your email.'],
                ['id-card', 'KYC & risk profile', 'Enter your PAN for KYC verification via KRA, answer the risk questionnaire and accept the terms.'],
                ['credit-card', 'Pay via CeFCoM', "Pay the plan fee through SEBI's CeFCoM, then submit your transaction reference for verification."],
                ['chart-bar', 'Access research', 'Once your payment is verified, recommendations and reports appear in your secure dashboard.'],
            ] as $i => [$icon, $title, $text])
                <li class="card relative p-6">
                    <span class="font-display text-5xl font-semibold text-sand-300" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <p class="mt-3 flex items-center gap-2 text-lg font-semibold text-ink-900">
                        <x-site.icon :name="$icon" class="h-5 w-5 text-accent-700" />
                        <span><span class="sr-only">Step {{ $i + 1 }}: </span>{{ $title }}</span>
                    </p>
                    <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
