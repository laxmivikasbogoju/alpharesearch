<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Support\PublicContentCache;
use Illuminate\View\View;

class CmsPageController extends Controller
{
    /** Public URL => cms_pages.slug */
    public const ROUTES = [
        'disclosures' => 'disclosures',
        'investor-charter' => 'investor-charter',
        'terms' => 'terms',
        'privacy' => 'privacy',
        'refund-policy' => 'refund-policy',
        'mitc' => 'mitc',
        'disclaimer' => 'disclaimer',
    ];

    public function show(string $slug): View
    {
        $page = CmsPage::where('slug', $slug)->firstOrFail();

        return view('pages.cms', ['page' => $page]);
    }

    public function complaints(): View
    {
        return view('pages.complaints', [
            'complaintStats' => PublicContentCache::latestComplaintStats(24),
            'complaintTrend' => PublicContentCache::complaintTrend(),
        ]);
    }
}
