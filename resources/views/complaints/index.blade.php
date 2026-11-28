<x-app-layout>
    <x-slot name="title">My complaints</x-slot>

    <div class="container-site max-w-4xl py-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl font-semibold text-ink-900">Complaints</h1>
                <p class="mt-1 text-ink-600">We aim to resolve every complaint within {{ ra_setting('grievance.resolve_within_days') }} days.</p>
            </div>
            <a href="{{ route('complaints.create') }}" class="btn-primary">Raise a complaint</a>
        </div>

        <div class="card mt-8 overflow-x-auto">
            <table class="table-compact">
                <thead><tr><th scope="col">Ticket</th><th scope="col">Subject</th><th scope="col">Received</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @forelse ($complaints as $c)
                        <tr>
                            <td><a href="{{ route('complaints.show', $c) }}" class="font-mono text-accent-700 underline">{{ $c->ticket_no }}</a></td>
                            <td class="max-w-xs truncate">{{ $c->subject }}</td>
                            <td>{{ $c->received_at->format('d M Y') }}</td>
                            <td><x-complaint-status :status="$c->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-ink-500">You haven't raised any complaints.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $complaints->links() }}</div>

        <div class="card mt-8 p-5 text-sm text-ink-600">
            <p class="font-semibold text-ink-900">Not satisfied with our resolution?</p>
            <p class="mt-1">You may escalate to <a href="{{ config('ra.regulator.scores_url') }}" target="_blank" rel="noopener noreferrer" class="text-accent-700 underline">SEBI SCORES</a> and thereafter to <a href="{{ config('ra.regulator.smart_odr_url') }}" target="_blank" rel="noopener noreferrer" class="text-accent-700 underline">SMART ODR</a>.</p>
        </div>
    </div>
</x-app-layout>
