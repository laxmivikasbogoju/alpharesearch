<x-site.layout :title="$page->title" :description="$page->summary">
    <div class="container-site py-14 sm:py-20">
        <nav aria-label="Breadcrumb" class="text-sm text-ink-500">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-accent-700">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('home') }}#disclosures" class="hover:text-accent-700">Disclosures</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-ink-700">{{ $page->title }}</li>
            </ol>
        </nav>

        <article class="mx-auto mt-8 max-w-3xl">
            <header class="border-b border-sand-300 pb-6">
                <h1 class="font-display text-4xl font-semibold tracking-tight text-ink-900">{{ $page->title }}</h1>
                @if ($page->summary)
                    <p class="mt-3 text-lg text-ink-600">{{ $page->summary }}</p>
                @endif
                <p class="mt-3 text-xs text-ink-500">Version {{ $page->version }} · Last updated {{ $page->updated_at->format('d M Y') }}</p>
            </header>
            <div class="cms-content mt-8">{!! \App\Support\CmsRenderer::render($page) !!}</div>
        </article>
    </div>
</x-site.layout>
