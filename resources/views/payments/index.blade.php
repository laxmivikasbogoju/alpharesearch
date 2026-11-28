<x-app-layout>
    <x-slot name="title">My payments</x-slot>

    <div class="container-site py-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl font-semibold text-ink-900">My payments</h1>
                <p class="mt-1 text-ink-600">Payment history, verification status and invoices.</p>
            </div>
            <a href="{{ route('plans.index') }}" class="btn-primary">Subscribe / renew</a>
        </div>

        <div class="card mt-8 overflow-x-auto">
            <table class="table-compact">
                <thead>
                    <tr>
                        <th scope="col">Submitted</th>
                        <th scope="col">Plan</th>
                        <th scope="col">Reference</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Status</th>
                        <th scope="col">Invoice</th>
                        <th scope="col"><span class="sr-only">Details</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td>{{ $p->created_at->format('d M Y') }}</td>
                            <td>{{ $p->plan->name }}</td>
                            <td class="font-mono text-xs">{{ $p->reference_id }}</td>
                            <td>{{ inr($p->total) }}</td>
                            <td><x-payment-status :status="$p->status" /></td>
                            <td>
                                @if ($p->isVerified())
                                    <a href="{{ route('payments.invoice', $p) }}" class="text-accent-700 underline">{{ $p->invoice_no }}</a>
                                @else
                                    <span class="text-ink-400">—</span>
                                @endif
                            </td>
                            <td><a href="{{ route('payments.show', $p) }}" class="text-accent-700 underline">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-ink-500">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $payments->links() }}</div>
    </div>
</x-app-layout>
