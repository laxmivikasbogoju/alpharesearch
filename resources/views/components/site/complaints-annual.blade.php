@props(['trend'])
<div class="overflow-x-auto rounded-xl border border-sand-300">
    <table class="table-compact">
        <caption class="sr-only">Trend of annual disposal of complaints</caption>
        <thead>
            <tr>
                <th scope="col">Financial year</th>
                <th scope="col">Carried forward from previous year</th>
                <th scope="col">Received during the year</th>
                <th scope="col">Resolved during the year</th>
                <th scope="col">Pending at end of year</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($trend as $row)
                <tr>
                    <th scope="row" class="!bg-transparent !font-medium">FY {{ $row['fy'] }}</th>
                    <td>{{ $row['pending_at_start'] }}</td>
                    <td>{{ $row['received'] }}</td>
                    <td>{{ $row['resolved'] }}</td>
                    <td>{{ $row['pending_at_end'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-ink-500">No complaints data published yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="mt-2 text-xs text-ink-500">Financial year runs April to March. A year in progress shows figures up to the latest published month.</p>
