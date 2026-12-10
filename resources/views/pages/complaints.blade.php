<x-site.layout title="Complaints Status" description="Monthly and annual status of investor complaints received by the Research Analyst.">
    <div class="container-site py-14 sm:py-20">
        <nav aria-label="Breadcrumb" class="text-sm text-ink-500">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-accent-700">Home</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-ink-700">Complaints Status</li>
            </ol>
        </nav>

        <h1 class="mt-8 font-display text-4xl font-semibold tracking-tight text-ink-900">Complaints Status</h1>
        <p class="mt-3 max-w-2xl text-ink-600">Disclosure of complaints received from investors, as published by {{ ra_setting('name') }} (SEBI Reg. No. {{ ra_setting('sebi_reg_no') }}).</p>

        <div class="mt-10">
            <x-site.complaints-status :stats="$complaintStats" />
        </div>
    </div>
</x-site.layout>
