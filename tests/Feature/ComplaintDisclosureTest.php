<?php

use App\Models\Complaint;
use App\Models\ComplaintStat;
use App\Services\ComplaintStatsService;
use App\Support\ComplaintDisclosure;
use Carbon\CarbonImmutable;

it('splits the monthly figures by source group', function () {
    $m = CarbonImmutable::parse('2026-10-01');
    Complaint::factory()->create(['source' => 'direct', 'received_at' => $m->addDays(1), 'resolved_at' => $m->addDays(3)]);
    Complaint::factory()->create(['source' => 'direct', 'received_at' => $m->addDays(2), 'resolved_at' => null]);
    Complaint::factory()->create(['source' => 'scores', 'received_at' => $m->subMonth()->addDays(5), 'resolved_at' => null]);
    Complaint::factory()->create(['source' => 'odr', 'received_at' => $m->addDays(4), 'resolved_at' => $m->addDays(5)]);

    $row = app(ComplaintStatsService::class)->computeMonth($m);

    expect($row['received'])->toBe(3)
        ->and($row['by_source']['direct'])->toMatchArray(['pending_at_start' => 0, 'received' => 2, 'resolved' => 1, 'pending_at_end' => 1, 'avg_resolution_days' => 2.0])
        ->and($row['by_source']['scores'])->toMatchArray(['pending_at_start' => 1, 'received' => 0, 'resolved' => 0, 'pending_at_end' => 1])
        ->and($row['by_source']['other'])->toMatchArray(['received' => 1, 'resolved' => 1]); // SMART ODR counts as "other"
});

it('builds the three disclosure tables with grand totals', function () {
    foreach ([['2026-02-01', 0, 2, 1, 1], ['2026-03-01', 1, 1, 2, 0], ['2026-04-01', 0, 3, 1, 2], ['2026-05-01', 2, 0, 1, 1]] as [$month, $start, $rec, $res, $end]) {
        ComplaintStat::create(['month' => $month, 'pending_at_start' => $start, 'received' => $rec, 'resolved' => $res, 'pending_at_end' => $end, 'is_manual' => true]);
    }

    $d = new ComplaintDisclosure(ComplaintStat::all()->shuffle(), '2026-02', CarbonImmutable::parse('2026-05-01'));

    expect($d->latest()->month->format('Y-m'))->toBe('2026-05')
        // Monthly trend: only FY 2026-27 (April onwards), oldest first.
        ->and($d->monthlyTrend()->map(fn ($s) => $s->month->format('M'))->all())->toBe(['Apr', 'May'])
        ->and(ComplaintDisclosure::total($d->monthlyTrend()))->toBe(['pending_at_start' => 0, 'received' => 3, 'resolved' => 2, 'pending_at_end' => 1])
        // Annual: oldest year first.
        ->and($d->annual()->pluck('fy')->all())->toBe(['2025-26', '2026-27'])
        ->and(ComplaintDisclosure::total($d->annual()))->toBe(['pending_at_start' => 0, 'received' => 6, 'resolved' => 5, 'pending_at_end' => 1])
        // Manual month without a breakdown: source rows show 0.
        ->and($d->bySource()[0]['received'])->toBe(0);
});

it('fills months with no published figures with zeros from the start month', function () {
    ComplaintStat::create(['month' => '2026-09-01', 'pending_at_start' => 0, 'received' => 2, 'resolved' => 1, 'pending_at_end' => 1, 'is_manual' => true]);

    $d = new ComplaintDisclosure(ComplaintStat::all(), '2026-08', CarbonImmutable::parse('2026-11-01'));

    expect($d->monthlyTrend()->map(fn ($s) => $s->month->format('M Y').':'.$s->pending_at_start.'/'.$s->received.'/'.$s->resolved.'/'.$s->pending_at_end)->all())
        ->toBe(['Aug 2026:0/0/0/0', 'Sep 2026:0/2/1/1', 'Oct 2026:1/0/0/1', 'Nov 2026:1/0/0/1'])
        ->and($d->latest()->month->format('Y-m'))->toBe('2026-11')
        ->and($d->annual()->all())->toBe([['fy' => '2026-27', 'pending_at_start' => 0, 'received' => 2, 'resolved' => 1, 'pending_at_end' => 1]]);
});

it('shows zeros instead of "no data" when nothing has been published', function () {
    config(['ra.complaints_disclosure_start' => now()->subMonthsNoOverflow(2)->format('Y-m')]);

    $this->get(route('pages.complaints'))
        ->assertOk()
        ->assertDontSee('No complaints data published yet')
        ->assertSee(now()->subMonthNoOverflow()->format('F Y'))
        ->assertSee(ComplaintStat::financialYearOf(now()->subMonthNoOverflow()));
});

it('shows the complaints status tables on the complaints page', function () {
    ComplaintStat::create(['month' => '2026-11-01', 'pending_at_start' => 0, 'received' => 0, 'resolved' => 0, 'pending_at_end' => 0, 'is_manual' => true]);

    $this->get(route('pages.complaints'))
        ->assertOk()
        ->assertSee('Data for the month ending 30 November 2026')
        ->assertSee('Directly from investors')
        ->assertSee('SEBI (SCORES)')
        ->assertSee('Grand Total')
        ->assertSee('November 2026');
});
