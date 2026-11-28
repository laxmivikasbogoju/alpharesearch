@props([
    'title' => null,
    'description' => null,
])
@php
    $brand = ra_setting('brand');
    $pageTitle = $title ? $title.' · '.$brand : $brand.' · SEBI Registered Research Analyst';
    $metaDescription = $description ?? $brand.' is a SEBI Registered Research Analyst (Reg. No. '.ra_setting('sebi_reg_no').') publishing disciplined, documented equity research. Investments in securities market are subject to market risks.';
@endphp
<!DOCTYPE html>
<html lang="en-IN" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="theme-color" content="#faf9f5">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
    <a href="#main" class="sr-only z-[100] rounded-md bg-ink-900 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
        Skip to main content
    </a>

    <x-site.compliance-bar />
    <x-site.header />

    <main id="main" tabindex="-1" class="focus:outline-none">
        {{ $slot }}
    </main>

    <x-site.footer />
    <x-site.whatsapp />

    @if ($showDisclaimerGate ?? true)
        <x-site.disclaimer-gate />
    @endif
</body>
</html>
