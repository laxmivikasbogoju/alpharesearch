<?php

namespace App\Models;

use App\Enums\RiskCategory;
use App\Support\PublicContentCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Plan extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    /** Segment keys => labels. Extend here if the RA adds a new research segment. */
    public const SEGMENTS = [
        'equity_cash' => 'Equity (Cash)',
        'fno' => 'Derivatives (F&O)',
        'commodity' => 'Commodity',
        'currency' => 'Currency',
        'multi' => 'Multi-segment',
    ];

    protected $fillable = [
        'name', 'slug', 'segment', 'min_risk_category', 'tagline', 'description', 'duration_days',
        'fee', 'gst_percent', 'features', 'is_active', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'fee' => 'decimal:2',
            'gst_percent' => 'decimal:2',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'duration_days' => 'integer',
            'min_risk_category' => RiskCategory::class,
        ];
    }

    protected static function booted(): void
    {
        // The public plan list is cached (PublicContentCache::activePlans()).
        foreach (['saved', 'deleted', 'restored', 'forceDeleted'] as $event) {
            static::$event(fn () => PublicContentCache::forgetPlans());
        }
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('fee');
    }

    public function hasGst(): bool
    {
        return (float) $this->gst_percent > 0;
    }

    /** False when the client's risk category is below the plan's minimum (they get a warning, not a block). */
    public function isSuitableFor(User $user): bool
    {
        if (! $this->min_risk_category) {
            return true;
        }

        $rank = [RiskCategory::Conservative->value => 1, RiskCategory::Moderate->value => 2, RiskCategory::Aggressive->value => 3];

        return $user->risk_category !== null
            && $rank[$user->risk_category->value] >= $rank[$this->min_risk_category->value];
    }

    protected function gstAmount(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->fee * (float) $this->gst_percent / 100, 2));
    }

    protected function totalFee(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->fee + $this->gst_amount, 2));
    }

    protected function segmentLabel(): Attribute
    {
        return Attribute::get(fn () => self::SEGMENTS[$this->segment] ?? $this->segment);
    }

    protected function durationLabel(): Attribute
    {
        return Attribute::get(function () {
            $d = (int) $this->duration_days;

            return match (true) {
                $d >= 365 && $d % 365 === 0 => ($d / 365).' '.str('year')->plural($d / 365),
                $d >= 30 && $d % 30 === 0 => ($d / 30).' '.str('month')->plural($d / 30),
                default => $d.' days',
            };
        });
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('plans');
    }
}
