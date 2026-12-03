<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Support\PublicContentCache;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** All data comes from PublicContentCache (invalidated by model events), so a warm home page runs no queries. */
    public function __invoke(): View
    {
        $pages = PublicContentCache::disclosurePages();

        // Accordion order per brief: … Disclaimer, then the complaint tables, then Privacy/Refund/MITC.
        $splitAt = $pages->search(fn (CmsPage $p) => $p->slug === 'disclaimer');
        $splitAt = $splitAt === false ? $pages->count() : $splitAt + 1;

        return view('home', [
            'plans' => PublicContentCache::activePlans(),
            'pagesBeforeComplaints' => $pages->slice(0, $splitAt),
            'pagesAfterComplaints' => $pages->slice($splitAt),
            'complaintStats' => PublicContentCache::latestComplaintStats(12),
            'complaintTrend' => PublicContentCache::complaintTrend(),
        ]);
    }
}
