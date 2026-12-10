<?php

namespace App\Models;

use App\Support\PublicContentCache;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ComplaintStat extends Model
{
    use LogsActivity;

    protected $fillable = [
        'month', 'pending_at_start', 'received', 'resolved', 'pending_at_end',
        'pending_over_3_months', 'avg_resolution_days', 'received_by_source', 'by_source', 'is_manual',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'date',
            'avg_resolution_days' => 'decimal:2',
            'received_by_source' => 'array',
            'by_source' => 'array',
            'is_manual' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => PublicContentCache::forgetComplaintStats());
        static::deleted(fn () => PublicContentCache::forgetComplaintStats());
    }

    /** Indian financial year label for a date, e.g. 2026-11-01 => "2026-27". */
    public static function financialYearOf(DateTimeInterface $date): string
    {
        $y = (int) $date->format('Y');
        $start = (int) $date->format('n') >= 4 ? $y : $y - 1;

        return $start.'-'.substr((string) ($start + 1), -2);
    }

    /**
     * Annual trend computed from the monthly rows (FY = April–March), newest first.
     *
     * @return Collection<int, array{fy: string, pending_at_start: int, received: int, resolved: int, pending_at_end: int}>
     */
    public static function annualTrend(): Collection
    {
        return static::annualTrendFrom(static::orderBy('month')->get());
    }

    /**
     * Same as annualTrend(), computed from rows already loaded (any order), so callers that
     * also show the monthly table need only one query.
     *
     * @param  Collection<int, self>  $rows
     * @return Collection<int, array{fy: string, pending_at_start: int, received: int, resolved: int, pending_at_end: int}>
     */
    public static function annualTrendFrom(Collection $rows): Collection
    {
        return $rows->sortBy(fn (self $s) => $s->month->getTimestamp())->values()
            ->groupBy(fn (self $s) => static::financialYearOf($s->month))
            ->map(fn (Collection $rows, string $fy) => [
                'fy' => $fy,
                'pending_at_start' => (int) $rows->first()->pending_at_start,
                'received' => (int) $rows->sum('received'),
                'resolved' => (int) $rows->sum('resolved'),
                'pending_at_end' => (int) $rows->last()->pending_at_end,
            ])
            ->sortKeysDesc()
            ->values();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('complaint_stats');
    }
}
