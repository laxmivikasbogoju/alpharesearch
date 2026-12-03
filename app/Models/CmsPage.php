<?php

namespace App\Models;

use App\Support\PublicContentCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Editable legal/compliance page. Each save that changes title/body bumps `version`
 * and snapshots the content into cms_page_versions (full history).
 */
class CmsPage extends Model
{
    use LogsActivity;

    protected $fillable = ['slug', 'title', 'summary', 'body', 'show_in_disclosures', 'sort_order', 'updated_by'];

    /** Transient change note captured by the admin form; not a column. */
    public ?string $changeNote = null;

    protected function casts(): array
    {
        return ['show_in_disclosures' => 'boolean', 'version' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(function (CmsPage $page) {
            if ($page->isDirty(['title', 'body'])) {
                $page->version = (int) $page->getOriginal('version') + 1;
            }
        });

        static::saved(function (CmsPage $page) {
            if ($page->wasRecentlyCreated || $page->wasChanged('version')) {
                $page->versions()->create([
                    'version' => $page->version ?? 1,
                    'title' => $page->title,
                    'body' => $page->body,
                    'change_note' => $page->changeNote ?? ($page->wasRecentlyCreated ? 'Initial version' : null),
                    'created_by' => $page->updated_by,
                ]);
            }

            PublicContentCache::forgetCmsPage($page);
        });

        static::deleted(fn (CmsPage $page) => PublicContentCache::forgetCmsPage($page));
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::where('slug', $slug)->first();
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CmsPageVersion::class)->orderByDesc('version');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['title', 'version', 'show_in_disclosures'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('cms');
    }
}
