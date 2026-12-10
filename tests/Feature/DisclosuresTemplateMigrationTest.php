<?php

use App\Models\CmsPage;

function runDisclosuresMigration(): void
{
    (require database_path('migrations/2026_12_10_000001_update_disclosures_page_from_template.php'))->up();
}

it('updates an unedited earlier copy of the disclosures page to the current template', function () {
    $page = CmsPage::updateOrCreate(['slug' => 'disclosures'], [
        'title' => 'Disclosures',
        'body' => file_get_contents(__DIR__.'/fixtures/disclosures-3c338f2.html'),
    ]);
    $version = $page->fresh()->version;

    runDisclosuresMigration();

    $page->refresh();
    expect($page->body)->toBe(file_get_contents(database_path('seeders/cms/disclosures.html')))
        ->and($page->version)->toBe($version + 1)
        ->and($page->versions()->first()->change_note)->toContain('disclosures template');
});

it('leaves a hand-edited disclosures page alone', function () {
    CmsPage::updateOrCreate(['slug' => 'disclosures'], ['title' => 'Disclosures', 'body' => '<p>Edited in the admin.</p>']);

    runDisclosuresMigration();

    expect(CmsPage::findBySlug('disclosures')->body)->toBe('<p>Edited in the admin.</p>');
});
