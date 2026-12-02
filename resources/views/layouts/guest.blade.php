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

    <div class="flex min-h-[calc(100vh-2.5rem)] flex-col items-center px-4 py-10 sm:justify-center">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <x-site.logo class="h-11 w-11" />
            <span class="font-display text-2xl font-semibold text-ink-900">{{ ra_setting('brand') }}</span>
        </a>
        <p class="mt-2 text-sm text-ink-500">SEBI Registered Research Analyst · Reg. No. <span class="font-semibold text-ink-700">{{ ra_setting('sebi_reg_no') }}</span></p>

        <main id="main" class="card mt-8 w-full max-w-md px-6 py-7 sm:px-8">
            {{ $slot }}
        </main>

        <p class="mt-6 max-w-md text-center text-xs leading-relaxed text-ink-500">
            Investment in securities market are subject to market risks. Read all the related documents carefully before investing. No assured returns.
            <a href="{{ route('pages.disclaimer') }}" class="underline hover:text-ink-700">Disclaimer</a> ·
            <a href="{{ route('pages.privacy') }}" class="underline hover:text-ink-700">Privacy</a>
        </p>
    </div>
</body>
</html>
