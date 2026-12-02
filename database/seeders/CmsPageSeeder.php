<?php

namespace Database\Seeders;

use App\Models\CmsPage;
use Illuminate\Database\Seeder;

/**
 * Seeds template legal/compliance pages from database/seeders/cms/*.html.
 * Existing pages are never overwritten, so admin edits survive a re-seed.
 * Bodies may contain [[tokens]] (e.g. [[brand]], [[sebi_reg_no]]) that are
 * replaced with ra_setting() values at render time.
 */
class CmsPageSeeder extends Seeder
{
    public const PAGES = [
        'disclosures' => ['Standard Disclosures', 'Registration details, conflicts of interest and AI-tool usage.'],
        'investor-charter' => ['Investor Charter', 'Vision, services, grievance redressal, and investor rights & responsibilities.'],
        'terms' => ['Terms of Usage', 'Rules for using this website and the client portal.'],
        'disclaimer' => ['Disclaimer', 'Market-risk and no-guarantee statements.'],
        'privacy' => ['Privacy Policy', 'What personal data we collect and how we protect it.'],
        'refund-policy' => ['Refund Policy', 'Fee refunds on early termination.'],
        'mitc' => ['Most Important Terms & Conditions (MITC)', 'The key terms every client must read before subscribing.'],
    ];

    /** Pages used inside the client portal, not listed under public disclosures. */
    public const INTERNAL_PAGES = [
        'cefcom-instructions' => ['How to pay via CeFCoM', 'Step-by-step instructions shown on the checkout page.'],
    ];

    public function run(): void
    {
        $order = 1;
        foreach (self::PAGES + self::INTERNAL_PAGES as $slug => [$title, $summary]) {
            CmsPage::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'summary' => $summary,
                'body' => file_get_contents(__DIR__."/cms/{$slug}.html"),
                'show_in_disclosures' => array_key_exists($slug, self::PAGES),
                'sort_order' => $order++,
            ]);
        }
    }
}
