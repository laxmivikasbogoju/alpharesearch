<?php

namespace App\Support;

use App\Models\CmsPage;

/**
 * Renders CMS page bodies: replaces [[tokens]] with (escaped) RA settings
 * and sanitises the result.
 *
 * Tokens are any key allowed by ra_setting(), e.g. [[brand]], [[sebi_reg_no]],
 * [[compliance_officer.email]], [[grievance.resolve_within_days]].
 */
class CmsRenderer
{
    /** Saved pages are cached (sanitised output only); see PublicContentCache::renderedHtml(). */
    public static function render(CmsPage|string|null $pageOrHtml): string
    {
        if ($pageOrHtml instanceof CmsPage && $pageOrHtml->exists && ! $pageOrHtml->isDirty('body')) {
            return PublicContentCache::renderedHtml($pageOrHtml, fn () => self::renderHtml($pageOrHtml->body));
        }

        return self::renderHtml($pageOrHtml instanceof CmsPage ? $pageOrHtml->body : (string) $pageOrHtml);
    }

    private static function renderHtml(?string $html): string
    {
        $html = (string) $html;

        // Only public, admin-editable keys may be used as tokens (never e.g. seed_admin.*).
        $allowed = config('ra.editable', []);

        $html = preg_replace_callback('/\[\[([a-z0-9_.]+)\]\]/i', function (array $m) use ($allowed) {
            if (! in_array($m[1], $allowed, true)) {
                return $m[0];
            }
            $value = ra_setting($m[1]);
            if (! is_scalar($value)) {
                return $m[0];
            }
            if ($m[1] === 'name') {
                $value = self::withNamePrefix((string) $value);
            }

            return e((string) $value);
        }, $html);

        return HtmlSanitizer::clean($html);
    }

    /** "Mr. Name", unless the configured name already starts with a title. */
    private static function withNamePrefix(string $name): string
    {
        $prefix = trim((string) config('ra.name_prefix', ''));
        if ($prefix === '' || preg_match('/^(mr|mrs|ms|miss|dr|shri|smt)\.?\s/i', $name)) {
            return $name;
        }

        return $prefix.' '.$name;
    }
}
