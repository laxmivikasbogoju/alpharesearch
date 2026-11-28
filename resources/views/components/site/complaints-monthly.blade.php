@props(['stats'])
<div class="overflow-x-auto rounded-xl border border-sand-300">
    <table class="table-compact">
        <caption class="sr-only">Monthly status of investor complaints</caption>
        <thead>
            <tr>
                <th scope="col">Month</th>
                <th scope="col">Pending at start of month</th>
                <th scope="col">Received</th>
                <th scope="col">Resolved</th>
                <th scope="col">Pending at end of month</th>
                <th scope="col">Pending &gt; 3 months</th>
                <th scope="col">Avg. resolution time (days)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stats as $row)
                <tr>
                    <th scope="row" class="!bg-transparent !font-medium">{{ $row->month->format('M Y') }}</th>
                    <td>{{ $row->pending_at_start }}</td>
                    <td>{{ $row->received }}</td>
                    <td>{{ $row->resolved }}</td>
                    <td>{{ $row->pending_at_end }}</td>
                    <td>{{ $row->pending_over_3_months }}</td>
                    <td>{{ $row->avg_resolution_days !== null ? rtrim(rtrim(number_format((float) $row->avg_resolution_days, 2), '0'), '.') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-ink-500">No complaints data published yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="mt-2 text-xs text-ink-500">Average resolution time is the mean of the time taken to resolve each complaint resolved in the month. Data is updated by the 7th of each month.</p>
