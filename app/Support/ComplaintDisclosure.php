<?php

namespace App\Support;

use App\Models\ComplaintStat;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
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

    /** First disclosed month, if a start month is set. */
    private ?CarbonImmutable $from = null;

    /**
     * @param  Collection<int, ComplaintStat>  $rows  any order
     * @param  string|null  $start  first month to disclose (YYYY-MM); default config('ra.complaints_disclosure_start')
     * @param  CarbonInterface|null  $until  last month to disclose; default last month (or the newest row, if later)
     */
    public function __construct(Collection $rows, ?string $start = null, ?CarbonInterface $until = null)
    {
        $rows = $rows->sortBy(fn (ComplaintStat $s) => $s->month->getTimestamp())->values();
        $start ??= config('ra.complaints_disclosure_start');

        if (! $start) {
            $this->rows = $rows;

            return;
        }

        // Every month from the start to the last month gets a row; months with no
        // published figures are zero, carrying forward the previous month's pending.
        $from = $this->from = CarbonImmutable::parse($start.'-01')->startOfMonth();
        $until = CarbonImmutable::parse($until ?? now()->subMonthNoOverflow())->startOfMonth();
        if ($rows->isNotEmpty() && $rows->last()->month->greaterThan($until)) {
            $until = CarbonImmutable::parse($rows->last()->month)->startOfMonth();
        }

        $byMonth = $rows->keyBy(fn (ComplaintStat $s) => $s->month->format('Y-m'));
        $earlier = $rows->filter(fn (ComplaintStat $s) => $s->month->lessThan($from));
        $carry = (int) ($earlier->last()?->pending_at_end ?? 0);

        $filled = collect();
        for ($m = $from; $m->lte($until); $m = $m->addMonthNoOverflow()) {
            $row = $byMonth->get($m->format('Y-m')) ?? new ComplaintStat([
                'month' => $m->toDateString(),
                'pending_at_start' => $carry, 'received' => 0, 'resolved' => 0,
                'pending_at_end' => $carry, 'pending_over_3_months' => 0,
            ]);
            $filled->push($row);
            $carry = (int) $row->pending_at_end;
        }

        $this->rows = $earlier->concat($filled)->values();
    }

    public function latest(): ?ComplaintStat
    {
        return $this->rows->last();
    }

    /**
     * Table 1 rows (one per source group). Figures not recorded per source (e.g. a
     * manually entered month) show as 0; the grand total always uses the month's totals.
     *
     * @return list<array{label: string, pending_at_start: int, received: int, resolved: int, pending_at_end: int, pending_over_3_months: int, avg_resolution_days: ?float}>
     */
    public function bySource(): array
    {
        $breakdown = $this->latest()?->by_source ?? [];

        $rows = [];
        foreach (self::SOURCE_LABELS as $key => $label) {
            $f = $breakdown[$key] ?? [];
            $rows[] = [
                'label' => $label,
                'pending_at_start' => (int) ($f['pending_at_start'] ?? 0),
                'received' => (int) ($f['received'] ?? 0),
                'resolved' => (int) ($f['resolved'] ?? 0),
                'pending_at_end' => (int) ($f['pending_at_end'] ?? 0),
                'pending_over_3_months' => (int) ($f['pending_over_3_months'] ?? 0),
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

        return $this->rows
            ->filter(fn (ComplaintStat $s) => ComplaintStat::financialYearOf($s->month) === $fy)
            ->filter(fn (ComplaintStat $s) => ! $this->from || ! $s->month->lessThan($this->from))
            ->values();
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
