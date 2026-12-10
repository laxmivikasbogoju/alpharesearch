<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintStat;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Builds the monthly complaint disclosure rows (complaint_stats) from the complaints table.
 *
 * For month M:
 *  pending_at_start = received before M and not resolved before M
 *  received         = received during M
 *  resolved         = resolved during M
 *  pending_at_end   = pending_at_start + received - resolved
 *  pending_over_3_months = still pending at month end and received more than 3 months before month end
 *  avg_resolution_days   = mean(resolved_at - received_at) for complaints resolved in M
 *
 * The same figures are also kept per disclosure source group (by_source), for the
 * SEBI "Number of client's complaints" table.
 */
class ComplaintStatsService
{
    /** Disclosure table rows => complaint sources counted in each. */
    public const SOURCE_GROUPS = [
        'direct' => ['direct'],
        'scores' => ['scores'],
        'other' => ['odr', 'other'],
    ];

    public function computeMonth(CarbonInterface $month): array
    {
        $start = CarbonImmutable::parse($month)->startOfMonth();
        $end = $start->endOfMonth();

        $totals = $this->figures($start, $end);
        $receivedSources = Complaint::whereBetween('received_at', [$start, $end])->pluck('source');

        return $totals + [
            'received_by_source' => collect(array_keys(Complaint::SOURCES))
                ->mapWithKeys(fn ($s) => [$s => $receivedSources->filter(fn ($v) => $v === $s)->count()])->all(),
            'by_source' => $this->computeBySource($month),
        ];
    }

    /** @return array<string, array<string, int|float|null>> figures per SOURCE_GROUPS key */
    public function computeBySource(CarbonInterface $month): array
    {
        $start = CarbonImmutable::parse($month)->startOfMonth();
        $end = $start->endOfMonth();

        return collect(self::SOURCE_GROUPS)
            ->map(fn (array $sources) => $this->figures($start, $end, $sources))
            ->all();
    }

    /** @param  list<string>|null  $sources  null = all complaints */
    private function figures(CarbonImmutable $start, CarbonImmutable $end, ?array $sources = null): array
    {
        $q = fn () => Complaint::query()->when($sources !== null, fn ($q) => $q->whereIn('source', $sources));

        $pendingAtStart = $q()->where('received_at', '<', $start)
            ->where(fn ($q) => $q->whereNull('resolved_at')->orWhere('resolved_at', '>=', $start))
            ->count();

        $received = $q()->whereBetween('received_at', [$start, $end])->count();
        $resolvedRows = $q()->whereBetween('resolved_at', [$start, $end])->get(['received_at', 'resolved_at']);

        $pendingOver3 = $q()->where('received_at', '<', $end->subMonthsNoOverflow(3))
            ->where(fn ($q) => $q->whereNull('resolved_at')->orWhere('resolved_at', '>', $end))
            ->count();

        return [
            'pending_at_start' => $pendingAtStart,
            'received' => $received,
            'resolved' => $resolvedRows->count(),
            'pending_at_end' => $pendingAtStart + $received - $resolvedRows->count(),
            'pending_over_3_months' => $pendingOver3,
            'avg_resolution_days' => $resolvedRows->isEmpty() ? null
                : round($resolvedRows->avg(fn ($c) => $c->received_at->diffInSeconds($c->resolved_at) / 86400), 2),
        ];
    }

    /**
     * Regenerate rows from the first complaint's month (or $from) up to and including $until (default: last month).
     * Rows marked is_manual are left untouched unless $overwriteManual is true.
     *
     * @return int number of rows written
     */
    public function regenerate(?CarbonInterface $from = null, ?CarbonInterface $until = null, bool $overwriteManual = false): int
    {
        $until = CarbonImmutable::parse($until ?? now()->subMonthNoOverflow())->startOfMonth();
        $firstReceived = Complaint::min('received_at');
        $from = CarbonImmutable::parse($from ?? ($firstReceived ?: $until))->startOfMonth();

        $written = 0;
        for ($m = $from; $m->lte($until); $m = $m->addMonthNoOverflow()) {
            $existing = ComplaintStat::whereDate('month', $m->toDateString())->first();
            if ($existing?->is_manual && ! $overwriteManual) {
                continue;
            }

            $row = $existing ?? new ComplaintStat(['month' => $m->toDateString()]);
            $row->fill($this->computeMonth($m) + ['is_manual' => false])->save();
            $written++;
        }

        return $written;
    }
}
