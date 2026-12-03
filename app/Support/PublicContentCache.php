<?php

namespace App\Support;

use App\Models\CmsPage;
use App\Models\ComplaintStat;
use App\Models\Plan;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cached read models for the public site (home page, CMS pages, complaint tables).
 *
 * Every entry is stored forever and dropped explicitly by model events
 * (CmsPage, Plan, ComplaintStat, Setting: see their booted() methods), so admin
 * edits show up on the next request. Nothing here relies on a TTL.
 */
final class PublicContentCache
{
    public const DISCLOSURE_PAGES = 'ra.public.disclosure_pages';

    public const ACTIVE_PLANS = 'ra.public.active_plans';

    public const COMPLAINT_STATS = 'ra.public.complaint_stats';

    public const DOCUMENT_VERSIONS = 'ra.public.document_versions';

    /** Changes whenever a Setting is saved or deleted; part of every rendered-HTML fingerprint. */
    public const SETTINGS_VERSION = 'ra.settings.version';

    /** Bump when CmsRenderer/HtmlSanitizer output changes in code, so cached HTML is re-rendered after deploy. */
    private const RENDER_VERSION = 1;

    /** Columns the disclosure accordion needs (body is needed to render; the rest of the row is not). */
    private const DISCLOSURE_COLUMNS = ['id', 'slug', 'title', 'summary', 'body', 'version', 'sort_order', 'updated_at'];

    /** @return Collection<int, CmsPage> pages shown in the home-page disclosures accordion, in order */
    public static function disclosurePages(): Collection
    {
        return Cache::rememberForever(self::DISCLOSURE_PAGES, fn () => CmsPage::where('show_in_disclosures', true)
            ->orderBy('sort_order')
            ->get(self::DISCLOSURE_COLUMNS));
    }

    /** @return Collection<int, Plan> */
    public static function activePlans(): Collection
    {
        return Cache::rememberForever(self::ACTIVE_PLANS, fn () => Plan::active()->get());
    }

    /** @return Collection<int, ComplaintStat> every monthly row, oldest first */
    public static function complaintStats(): Collection
    {
        return Cache::rememberForever(self::COMPLAINT_STATS, fn () => ComplaintStat::orderBy('month')->get());
    }

    /** @return Collection<int, ComplaintStat> the latest $months rows, newest first */
    public static function latestComplaintStats(int $months): Collection
    {
        return self::complaintStats()->reverse()->take($months)->values();
    }

    /** @return Collection<int, array{fy: string, pending_at_start: int, received: int, resolved: int, pending_at_end: int}> */
    public static function complaintTrend(): Collection
    {
        return ComplaintStat::annualTrendFrom(self::complaintStats());
    }

    /**
     * Rendered (token-replaced and sanitised) HTML of a CMS page. Only the sanitised
     * output is cached; the fingerprint covers the page version, its last update, the
     * admin Settings (token values) and the RA config (token fallbacks from .env).
     */
    public static function renderedHtml(CmsPage $page, callable $render): string
    {
        $key = 'ra.cms.html.'.$page->getKey();
        $fingerprint = implode('|', [
            self::RENDER_VERSION,
            $page->version,
            $page->updated_at?->getTimestamp(),
            self::settingsVersion(),
            self::configHash(),
        ]);

        $cached = Cache::get($key);
        if (is_array($cached) && ($cached['fp'] ?? null) === $fingerprint) {
            return $cached['html'];
        }

        $html = $render();
        Cache::forever($key, ['fp' => $fingerprint, 'html' => $html]);

        return $html;
    }

    public static function settingsVersion(): string
    {
        return Cache::rememberForever(self::SETTINGS_VERSION, fn () => (string) Str::uuid());
    }

    /* ------------------------------------------------------------------ */
    /* Invalidation (called from model events)                            */
    /* ------------------------------------------------------------------ */

    public static function forgetCmsPage(CmsPage $page): void
    {
        $id = $page->getKey();
        self::invalidate(function () use ($id) {
            Cache::forget('ra.cms.html.'.$id);
            Cache::forget(self::DISCLOSURE_PAGES);
            Cache::forget(self::DOCUMENT_VERSIONS);
        });
    }

    public static function forgetPlans(): void
    {
        self::invalidate(fn () => Cache::forget(self::ACTIVE_PLANS));
    }

    public static function forgetComplaintStats(): void
    {
        self::invalidate(fn () => Cache::forget(self::COMPLAINT_STATS));
    }

    /** Settings feed [[token]] values: a new version makes every cached page re-render. */
    public static function bumpSettingsVersion(): void
    {
        self::invalidate(fn () => Cache::forever(self::SETTINGS_VERSION, (string) Str::uuid()));
    }

    /**
     * Run an invalidation now and, inside a DB transaction (Filament saves use one), again after commit.
     * Otherwise a request that reads between the model event and the commit could re-cache the old rows,
     * and with no TTL they would stay stale.
     */
    public static function invalidate(Closure $forget): void
    {
        $forget();

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($forget);
        }
    }

    /** RA config can change on deploy (.env + config:cache) while the file cache survives. A few KB: cheap to hash. */
    private static function configHash(): string
    {
        return md5(serialize(config('ra')));
    }
}
