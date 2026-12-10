<?php

namespace App\Support;

use App\Models\ComplaintStat;
use Illuminate\Support\Collection;

/**
 * The three SEBI complaint-disclosure tables, built from the monthly complaint_stats rows:
 *  1. Number of client's complaints for the latest month, by source, with a grand total.
 *  2. Trend of monthly disposal for the financial year of the latest month.
 *  3. Annual disposal, oldest year first.
 */
class ComplaintDisclosure
{
    public const SOURCE_LABELS = [
        'direct' => 'Directly from investors',
        'scores' => 'SEBI (SCORES)',
        'other' => 'Other sources (if any)',
    ];

    /** @var Collection<int, ComplaintStat> ascending by month */
    private Collection $rows;

    /** @param  Collection<int, ComplaintStat>  $rows  any order */
    public function __construct(Collection $rows)
    {
        $this->rows = $rows->sortBy(fn (ComplaintStat $s) => $s->month->getTimestamp())->values();
    }

    public function latest(): ?ComplaintStat
    {
        return $this->rows->last();
    }

    /**
     * Table 1 rows (one per source group). Figures are null when a manually entered
     * month has no per-source breakdown.
     *
     * @return list<array{label: string, pending_at_start: ?int, received: ?int, resolved: ?int, pending_at_end: ?int, pending_over_3_months: ?int, avg_resolution_days: ?float}>
     */
    public function bySource(): array
    {
        $stat = $this->latest();
        $breakdown = $stat?->by_source;
        // A month with no complaints at all has a trivially empty breakdown.
        $allZero = $stat && ! $stat->pending_at_start && ! $stat->received && ! $stat->resolved && ! $stat->pending_at_end;

        $rows = [];
        foreach (self::SOURCE_LABELS as $key => $label) {
            $f = $breakdown[$key] ?? ($allZero ? ['pending_at_start' => 0, 'received' => 0, 'resolved' => 0, 'pending_at_end' => 0, 'pending_over_3_months' => 0] : []);
            $rows[] = [
                'label' => $label,
                'pending_at_start' => isset($f['pending_at_start']) ? (int) $f['pending_at_start'] : null,
                'received' => isset($f['received']) ? (int) $f['received'] : null,
                'resolved' => isset($f['resolved']) ? (int) $f['resolved'] : null,
                'pending_at_end' => isset($f['pending_at_end']) ? (int) $f['pending_at_end'] : null,
                'pending_over_3_months' => isset($f['pending_over_3_months']) ? (int) $f['pending_over_3_months'] : null,
                'avg_resolution_days' => isset($f['avg_resolution_days']) ? (float) $f['avg_resolution_days'] : null,
            ];
        }

        return $rows;
    }

    /**
     * Table 2: months of the latest month's financial year, oldest first.
     *
     * @return Collection<int, ComplaintStat>
     */
    public function monthlyTrend(): Collection
    {
        $latest = $this->latest();
        if (! $latest) {
            return collect();
        }
        $fy = ComplaintStat::financialYearOf($latest->month);

        return $this->rows->filter(fn (ComplaintStat $s) => ComplaintStat::financialYearOf($s->month) === $fy)->values();
    }

    /**
     * Table 3: financial years, oldest first.
     *
     * @return Collection<int, array{fy: string, pending_at_start: int, received: int, resolved: int, pending_at_end: int}>
     */
    public function annual(): Collection
    {
        return ComplaintStat::annualTrendFrom($this->rows)->reverse()->values();
    }

    /**
     * Grand total of a run of periods (oldest first): carried forward from the first,
     * received and resolved summed, pending at the end of the last.
     *
     * @param  iterable<int, ComplaintStat|array>  $periods
     * @return array{pending_at_start: int, received: int, resolved: int, pending_at_end: int}
     */
    public static function total(iterable $periods): array
    {
        $periods = collect($periods)->map(fn ($p) => $p instanceof ComplaintStat ? $p->only(['pending_at_start', 'received', 'resolved', 'pending_at_end']) : $p);

        return [
            'pending_at_start' => (int) ($periods->first()['pending_at_start'] ?? 0),
            'received' => (int) $periods->sum('received'),
            'resolved' => (int) $periods->sum('resolved'),
            'pending_at_end' => (int) ($periods->last()['pending_at_end'] ?? 0),
        ];
    }
}
