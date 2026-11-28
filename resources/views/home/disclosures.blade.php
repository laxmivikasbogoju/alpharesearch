<section id="disclosures" class="scroll-mt-24 border-t border-sand-300/60 bg-white/60 py-20" aria-labelledby="disclosures-title">
    <div class="container-site">
        <div class="max-w-2xl">
            <p class="eyebrow">Compliance &amp; Disclosures</p>
            <h2 id="disclosures-title" class="section-title mt-2">Everything we're required to tell you, in one place</h2>
            <p class="mt-4 text-ink-600">Each document also has its own page you can bookmark or share.</p>
        </div>

        <div class="card mt-10 overflow-hidden">
            @foreach ($pagesBeforeComplaints as $page)
                <x-site.accordion-item :id="'acc-'.$page->slug" :title="$page->title" :summary="$page->summary" :href="route('pages.'.$page->slug)">
                    <div class="cms-content">{!! \App\Support\CmsRenderer::render($page) !!}</div>
                </x-site.accordion-item>
            @endforeach

            <x-site.accordion-item id="acc-complaints-monthly" title="Monthly Complaints Status" summary="Complaints received, resolved and pending, month by month." :href="route('pages.complaints')">
                <x-site.complaints-monthly :stats="$complaintStats" />
            </x-site.accordion-item>

            <x-site.accordion-item id="acc-complaints-annual" title="Annual Complaints Trend" summary="Financial-year-wise disposal of complaints." :href="route('pages.complaints')">
                <x-site.complaints-annual :trend="$complaintTrend" />
            </x-site.accordion-item>

            @foreach ($pagesAfterComplaints as $page)
                <x-site.accordion-item :id="'acc-'.$page->slug" :title="$page->title" :summary="$page->summary" :href="route('pages.'.$page->slug)">
                    <div class="cms-content">{!! \App\Support\CmsRenderer::render($page) !!}</div>
                </x-site.accordion-item>
            @endforeach
        </div>
    </div>
</section>
