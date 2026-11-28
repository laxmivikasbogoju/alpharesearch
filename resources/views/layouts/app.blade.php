<!DOCTYPE html>
<html lang="en-IN" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ ra_setting('brand') }} · Client Portal</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
    <a href="#main" class="sr-only z-50 rounded-md bg-ink-900 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to main content</a>

    <x-site.compliance-bar />
    @include('layouts.navigation')

    @isset($header)
        <header class="border-b border-sand-300/60 bg-white/60">
            <div class="container-site py-6">
                {{ $header }}
            </div>
        </header>
    @endisset

    <main id="main" tabindex="-1" class="focus:outline-none">
        {{ $slot }}
    </main>

    <footer class="mt-16 border-t border-sand-300/60">
        <div class="container-site space-y-1 py-6 text-xs leading-relaxed text-ink-500">
            <p>{{ ra_setting('name') }} · SEBI Reg. No. {{ ra_setting('sebi_reg_no') }} · BSE Enlistment No. {{ ra_setting('bse_enlistment_no') }}</p>
            <p>Investment in securities market are subject to market risks. Read all the related documents carefully before investing. Registration granted by SEBI, enlistment as RA with Exchange and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.</p>
            <p>
                <a href="{{ route('pages.terms') }}" class="underline hover:text-ink-700">Terms</a> ·
                <a href="{{ route('pages.mitc') }}" class="underline hover:text-ink-700">MITC</a> ·
                <a href="{{ route('pages.investor-charter') }}" class="underline hover:text-ink-700">Investor Charter</a> ·
                <a href="{{ route('pages.privacy') }}" class="underline hover:text-ink-700">Privacy</a> ·
                Grievances: <a href="mailto:{{ ra_setting('grievance_officer.email') }}" class="underline hover:text-ink-700">{{ ra_setting('grievance_officer.email') }}</a>
            </p>
        </div>
    </footer>
</body>
</html>
