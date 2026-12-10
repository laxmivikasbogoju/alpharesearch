<?php

use App\Models\CmsPage;
use Illuminate\Database\Migrations\Migration;

/**
 * Bring the live "disclosures" CMS page up to date with
 * database/seeders/cms/disclosures.html (the seeder only creates pages, it
 * never updates them).
 *
 * Only replaces the body if it is still an earlier, unedited copy of the
 * template, so text changed in Admin → CMS pages is never overwritten.
 * Saving through the model bumps the version, records it in the page's
 * version history (restorable from the admin) and clears the page cache.
 */
return new class extends Migration
{
    /** sha256 of earlier committed versions of the template (CRLF → LF, trimmed). */
    private const PREVIOUS_TEMPLATES = [
        'eddac5d3e6dad9e088bdfa6d38fd915fe9a288a1899cfd279ba2781f4e1b772f', // 3c338f2
        '27c4dc7ee631ef6817301fac5294f22fe4d070403d4815043de7f22286965003', // 97f9eb1
    ];

    public function up(): void
    {
        $page = CmsPage::findBySlug('disclosures');
        if (! $page) {
            return; // fresh install: the seeder creates it from the current template
        }

        if (! in_array(hash('sha256', self::normalise($page->body)), self::PREVIOUS_TEMPLATES, true)) {
            return; // edited by hand, or already current: leave it alone
        }

        $page->body = file_get_contents(database_path('seeders/cms/disclosures.html'));
        $page->changeNote = 'Updated from the disclosures template (business activities, AI tools, About the Research Analyst)';
        $page->save();
    }

    public function down(): void
    {
        // Earlier versions can be restored from the page's version history in the admin.
    }

    private static function normalise(?string $html): string
    {
        return trim(str_replace("\r\n", "\n", (string) $html));
    }
};
