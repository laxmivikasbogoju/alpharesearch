@props(['stats'])
@php
    $d = new \App\Support\ComplaintDisclosure($stats);
    $latest = $d->latest();
    $bySource = $d->bySource();
    $monthly = $d->monthlyTrend();
    $annual = $d->annual();
    $monthlyTotal = \App\Support\ComplaintDisclosure::total($monthly);
    $annualTotal = \App\Support\ComplaintDisclosure::total($annual);

    $num = fn ($v) => $v === null ? '—' : $v;
    $avg = fn ($v) => $v === null ? 'N.A.' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.').' days';
    $sum = fn (string $k) => collect($bySource)->every(fn ($r) => $r[$k] !== null) ? collect($bySource)->sum($k) : null;

    $table = 'w-full min-w-[40rem] border-collapse text-sm tabular-nums';
    $th = 'border border-sand-300 bg-sand px-3 py-2.5 text-center align-middle font-semibold text-ink-900';
    $td = 'border border-sand-300 px-3 py-2 text-center text-ink-700';
    $tdLabel = 'border border-sand-300 px-3 py-2 text-left font-medium text-ink-800';
    $totalRow = 'bg-accent-50/70 font-semibold text-ink-900';
@endphp

<div class="space-y-10">
    {{-- 1. Number of client's complaints --}}
    <section aria-labelledby="cs-number-title">
        <h3 id="cs-number-title" class="font-display text-xl font-semibold text-ink-900">Number of Client's Complaints</h3>
        <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-ink-500">
            @if ($latest) (Data for the month ending {{ $latest->month->endOfMonth()->format('d F Y') }}) @else (No data published yet) @endif
        </p>
        <div class="mt-4 overflow-x-auto rounded-xl border border-sand-300 bg-white">
            <table class="{{ $table }}">
                <caption class="sr-only">Number of client's complaints by source</caption>
                <thead>
                    <tr>
                        <th scope="col" class="{{ $th }} !text-left">Received from</th>
                        <th scope="col" class="{{ $th }}">Pending at the end of last month</th>
                        <th scope="col" class="{{ $th }}">Received</th>
                        <th scope="col" class="{{ $th }}">Resolved *</th>
                        <th scope="col" class="{{ $th }}">Total Pending #</th>
                        <th scope="col" class="{{ $th }}">Pending complaints &gt; 3 months</th>
                        <th scope="col" class="{{ $th }}">Average Resolution time ^ (in days)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bySource as $i => $row)
                        <tr>
                            <th scope="row" class="{{ $tdLabel }}">{{ $row['label'] }}</th>
                            <td class="{{ $td }}">{{ $num($row['pending_at_start']) }}</td>
                            <td class="{{ $td }}">{{ $num($row['received']) }}</td>
                            <td class="{{ $td }}">{{ $num($row['resolved']) }}</td>
                            <td class="{{ $td }}">{{ $num($row['pending_at_end']) }}</td>
                            <td class="{{ $td }}">{{ $num($row['pending_over_3_months']) }}</td>
                            <td class="{{ $td }}">{{ $avg($row['avg_resolution_days']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="{{ $totalRow }}">
                        <th scope="row" class="{{ $tdLabel }} !font-semibold">Grand Total</th>
                        <td class="{{ $td }} !text-ink-900">{{ $latest ? $latest->pending_at_start : $num($sum('pending_at_start')) }}</td>
                        <td class="{{ $td }} !text-ink-900">{{ $latest ? $latest->received : $num($sum('received')) }}</td>
                        <td class="{{ $td }} !text-ink-900">{{ $latest ? $latest->resolved : $num($sum('resolved')) }}</td>
                        <td class="{{ $td }} !text-ink-900">{{ $latest ? $latest->pending_at_end : $num($sum('pending_at_end')) }}</td>
                        <td class="{{ $td }} !text-ink-900">{{ $latest ? $latest->pending_over_3_months : $num($sum('pending_over_3_months')) }}</td>
                        <td class="{{ $td }} !text-ink-900">{{ $avg($latest?->avg_resolution_days) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- 2. Trend of monthly disposal --}}
    <section aria-labelledby="cs-monthly-title">
        <h3 id="cs-monthly-title" class="font-display text-xl font-semibold text-ink-900">Trend of Monthly Disposal of Complaints</h3>
        @if ($latest)
            <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-ink-500">Financial year {{ \App\Models\ComplaintStat::financialYearOf($latest->month) }}</p>
        @endif
        <div class="mt-4 overflow-x-auto rounded-xl border border-sand-300 bg-white">
            <table class="{{ $table }}">
                <caption class="sr-only">Trend of monthly disposal of complaints</caption>
                <thead>
                    <tr>
                        <th scope="col" class="{{ $th }}">Sr. No.</th>
                        <th scope="col" class="{{ $th }} !text-left">Month</th>
                        <th scope="col" class="{{ $th }}">Carried forward from previous month</th>
                        <th scope="col" class="{{ $th }}">Received</th>
                        <th scope="col" class="{{ $th }}">Resolved *</th>
                        <th scope="col" class="{{ $th }}">Pending #</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($monthly as $i => $row)
                        <tr>
                            <td class="{{ $td }}">{{ $i + 1 }}</td>
                            <th scope="row" class="{{ $tdLabel }}">{{ $row->month->format('F Y') }}</th>
                            <td class="{{ $td }}">{{ $row->pending_at_start }}</td>
                            <td class="{{ $td }}">{{ $row->received }}</td>
                            <td class="{{ $td }}">{{ $row->resolved }}</td>
                            <td class="{{ $td }}">{{ $row->pending_at_end }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="{{ $td }} text-ink-500">No complaints data published yet.</td></tr>
                    @endforelse
                    @if ($monthly->isNotEmpty())
                        <tr class="{{ $totalRow }}">
                            <td class="{{ $td }} !text-ink-900">{{ $monthly->count() + 1 }}</td>
                            <th scope="row" class="{{ $tdLabel }} !font-semibold">Grand Total</th>
                            <td class="{{ $td }} !text-ink-900">{{ $monthlyTotal['pending_at_start'] }}</td>
                            <td class="{{ $td }} !text-ink-900">{{ $monthlyTotal['received'] }}</td>
                            <td class="{{ $td }} !text-ink-900">{{ $monthlyTotal['resolved'] }}</td>
                            <td class="{{ $td }} !text-ink-900">{{ $monthlyTotal['pending_at_end'] }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    {{-- 3. Annual disposal --}}
    <section aria-labelledby="cs-annual-title">
        <h3 id="cs-annual-title" class="font-display text-xl font-semibold text-ink-900">Trend of Annual Disposal of Complaints</h3>
        <div class="mt-4 overflow-x-auto rounded-xl border border-sand-300 bg-white">
            <table class="{{ $table }}">
                <caption class="sr-only">Trend of annual disposal of complaints</caption>
                <thead>
                    <tr>
                        <th scope="col" class="{{ $th }}">Sr. No.</th>
                        <th scope="col" class="{{ $th }} !text-left">Year</th>
                        <th scope="col" class="{{ $th }}">Carried forward from previous year</th>
                        <th scope="col" class="{{ $th }}">Received</th>
                        <th scope="col" class="{{ $th }}">Resolved *</th>
                        <th scope="col" class="{{ $th }}">Pending #</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($annual as $i => $row)
                        <tr>
                            <td class="{{ $td }}">{{ $i + 1 }}</td>
                            <th scope="row" class="{{ $tdLabel }}">{{ $row['fy'] }}</th>
                            <td class="{{ $td }}">{{ $row['pending_at_start'] }}</td>
                            <td class="{{ $td }}">{{ $row['received'] }}</td>
                            <td class="{{ $td }}">{{ $row['resolved'] }}</td>
                            <td class="{{ $td }}">{{ $row['pending_at_end'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="{{ $td }} text-ink-500">No complaints data published yet.</td></tr>
                    @endforelse
                    @if ($annual->isNotEmpty())
                        <tr class="{{ $totalRow }}">
                            <td class="{{ $td }} !text-ink-900">{{ $annual->count() + 1 }}</td>
                            <th scope="row" class="{{ $tdLabel }} !font-semibold">Grand Total</th>
                            <td class="{{ $td }} !text-ink-900">{{ $annualTotal['pending_at_start'] }}</td>
                            <td class="{{ $td }} !text-ink-900">{{ $annualTotal['received'] }}</td>
                            <td class="{{ $td }} !text-ink-900">{{ $annualTotal['resolved'] }}</td>
                            <td class="{{ $td }} !text-ink-900">{{ $annualTotal['pending_at_end'] }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    <div class="space-y-1 text-xs leading-relaxed text-ink-500">
        <p>* Includes complaints of previous months resolved in the current month, if any.</p>
        <p># Includes total complaints pending as on the last day of the month (or year), if any.</p>
        <p>^ Average resolution time is the total time taken to resolve each complaint resolved in the current month, divided by the number of complaints resolved in the current month.</p>
        <p>Financial year runs April to March. Data is updated by the 7th of each month.</p>
    </div>
</div>
