<?php

namespace App\Models;

use App\Enums\RecommendationAction;
use App\Enums\RecommendationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use LogicException;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * SEBI record keeping: once published, the call's core terms are frozen.
 * Later changes must be recorded as a RecommendationUpdate (the admin flow in Phase 6 does this).
 * Hard deletes are blocked; soft delete only, with a reason.
 */
class Recommendation extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    /** Fields that may not change on a published recommendation (use an update entry instead). */
    public const FROZEN_AFTER_PUBLISH = [
        'plan_id', 'segment', 'instrument', 'exchange', 'action', 'entry_low', 'entry_high',
        'target1', 'target2', 'stop_loss', 'horizon', 'rationale', 'published_at', 'created_by',
    ];

    public const EXCHANGES = ['NSE' => 'NSE', 'BSE' => 'BSE', 'MCX' => 'MCX', 'NCDEX' => 'NCDEX'];

    protected $fillable = [
        'plan_id', 'segment', 'instrument', 'exchange', 'action', 'entry_low', 'entry_high',
        'target1', 'target2', 'stop_loss', 'horizon', 'rationale', 'risk_disclosure', 'status',
    ];

    protected function casts(): array
    {
        return [
            'action' => RecommendationAction::class,
            'status' => RecommendationStatus::class,
            'entry_low' => 'decimal:2',
            'entry_high' => 'decimal:2',
            'target1' => 'decimal:2',
            'target2' => 'decimal:2',
            'stop_loss' => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Recommendation $rec) {
            if ($rec->getOriginal('published_at') !== null) {
                $illegal = array_values(array_intersect(array_keys($rec->getDirty()), self::FROZEN_AFTER_PUBLISH));
                if ($illegal !== []) {
                    throw new LogicException('Published recommendations are immutable (changed: '.implode(', ', $illegal).'). Add an update entry instead.');
                }
            }
        });

        static::forceDeleting(function () {
            throw new LogicException('Recommendations cannot be hard-deleted (SEBI record keeping). Soft delete with a reason instead.');
        });
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    /** Instrument type derived from segment + symbol: Stock / Futures / Option / Commodity / Currency. */
    public function instrumentType(): ?string
    {
        $symbol = strtoupper(trim((string) $this->instrument));

        return match ($this->segment) {
            'equity_cash' => 'Stock',
            'fno' => preg_match('/\b(CE|PE|CALL|PUT)$/', $symbol) ? 'Option' : 'Futures',
            'commodity' => 'Commodity',
            'currency' => 'Currency',
            default => null,
        };
    }

    /** Short client-facing name, e.g. "RELIANCE (Stock)", "RELIANCE FUT", "NIFTY 24500 CE". */
    public function instrumentLabel(): string
    {
        $symbol = strtoupper(trim((string) $this->instrument));

        return match ($this->instrumentType()) {
            'Futures' => str_contains($symbol, 'FUT') ? $symbol : $symbol.' FUT',
            'Option' => $symbol,
            null => $symbol,
            default => $symbol.' ('.$this->instrumentType().')',
        };
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Published recommendations visible to a user through their currently active subscriptions.
     * Pass the user's active subscriptions (with `plan`) if already loaded, to skip reloading them.
     *
     * @param  Collection<int, Subscription>|null  $activeSubscriptions
     */
    public function scopeVisibleTo(Builder $query, User $user, ?Collection $activeSubscriptions = null): Builder
    {
        $subs = $activeSubscriptions ?? $user->activeSubscriptions()->with('plan:id,segment')->get();

        if ($subs->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        $planIds = $subs->pluck('plan_id')->unique()->values();
        $segments = $subs->pluck('plan.segment')->filter()->unique()->values();

        return $query->published()->where(function (Builder $q) use ($planIds, $segments) {
            $q->whereIn('plan_id', $planIds)
                ->orWhere(fn (Builder $q) => $q->whereNull('plan_id')->whereIn('segment', $segments));
        });
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(RecommendationUpdate::class)->orderBy('created_at');
    }

    public function files(): HasMany
    {
        return $this->hasMany(RecommendationFile::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([...$this->fillable, 'published_at', 'deleted_at', 'delete_reason'])
            ->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('recommendations');
    }
}
