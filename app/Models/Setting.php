<?php

namespace App\Models;

use App\Support\PublicContentCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Admin key/value overrides for config('ra.*'). Read via ra_setting(). */
class Setting extends Model
{
    use LogsActivity;

    public const CACHE_KEY = 'ra.settings';

    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        // Settings feed CMS [[tokens]]: bumping the version re-renders cached CMS HTML on the next request.
        $flush = function () {
            PublicContentCache::invalidate(fn () => Cache::forget(self::CACHE_KEY));
            PublicContentCache::bumpSettingsVersion();
        };
        static::saved($flush);
        static::deleted($flush);
    }

    /** @return array<string, string|null> */
    public static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['key', 'value'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('settings');
    }
}
