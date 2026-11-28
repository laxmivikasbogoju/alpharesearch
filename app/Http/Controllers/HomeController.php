<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\ComplaintStat;
use App\Models\Plan;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $pages = CmsPage::where('show_in_disclosures', true)->orderBy('sort_order')->get();

        // Accordion order per brief: … Disclaimer, then the complaint tables, then Privacy/Refund/MITC.
        $splitAt = $pages->search(fn (CmsPage $p) => $p->slug === 'disclaimer');
        $splitAt = $splitAt === false ? $pages->count() : $splitAt + 1;

        return view('home', [
            'plans' => Plan::active()->get(),
            'pagesBeforeComplaints' => $pages->slice(0, $splitAt),
            'pagesAfterComplaints' => $pages->slice($splitAt),
            'complaintStats' => ComplaintStat::orderByDesc('month')->limit(12)->get(),
            'complaintTrend' => ComplaintStat::annualTrend(),
        ]);
    }
}
