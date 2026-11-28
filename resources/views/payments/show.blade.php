<x-app-layout>
    <x-slot name="title">Payment {{ $payment->reference_id }}</x-slot>

    <div class="container-site max-w-3xl py-10">
        <a href="{{ route('payments.index') }}" class="text-sm text-ink-500 hover:text-accent-700">← My payments</a>

        @if (session('status'))
            <div class="mt-4 rounded-lg border border-accent-200 bg-accent-50 px-4 py-3 text-sm text-accent-900" role="status">{{ session('status') }}</div>
        @endif

        <div class="card mt-4 p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="font-display text-2xl font-semibold text-ink-900">{{ $payment->plan->name }}</h1>
                    <p class="mt-1 font-mono text-sm text-ink-500">{{ $payment->reference_id }}</p>
                </div>
                <x-payment-status :status="$payment->status" class="text-sm" />
            </div>

            <dl class="mt-6 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-ink-500">Method</dt><dd class="text-ink-900">{{ $payment->method === 'CEFCOM' ? 'CeFCoM' : $payment->method }}</dd></div>
                <div><dt class="text-ink-500">Paid on</dt><dd class="text-ink-900">{{ $payment->paid_on->format('d M Y') }}</dd></div>
                <div><dt class="text-ink-500">Invoice total</dt><dd class="text-ink-900">{{ inr($payment->total) }}</dd></div>
                <div><dt class="text-ink-500">Amount declared</dt><dd class="text-ink-900">{{ inr($payment->amount_paid) }}</dd></div>
                <div><dt class="text-ink-500">Submitted</dt><dd class="text-ink-900">{{ $payment->created_at->format('d M Y, h:i A') }}</dd></div>
                @if ($payment->verified_at)
                    <div><dt class="text-ink-500">{{ $payment->isVerified() ? 'Verified' : 'Reviewed' }} on</dt><dd class="text-ink-900">{{ $payment->verified_at->format('d M Y, h:i A') }}</dd></div>
                @endif
                @if ($payment->screenshot_path)
                    <div><dt class="text-ink-500">Receipt</dt><dd><a href="{{ route('payments.proof', $payment) }}" target="_blank" class="text-accent-700 underline">View uploaded file</a></dd></div>
                @endif
                @if ($payment->client_remarks)
                    <div class="sm:col-span-2"><dt class="text-ink-500">Your remarks</dt><dd class="text-ink-900">{{ $payment->client_remarks }}</dd></div>
                @endif
            </dl>

            @if ($payment->isPending())
                <p class="mt-6 flex gap-2 rounded-lg bg-amber-50 p-4 text-sm text-amber-900">
                    <x-site.icon name="clock" class="h-5 w-5 flex-none" />
                    We're matching this reference with the CeFCoM statement, usually within one working day. Your subscription starts on the day of verification.
                </p>
            @elseif ($payment->isVerified())
                <div class="mt-6 rounded-lg bg-accent-50 p-4 text-sm text-accent-900">
                    <p>Subscription active: <strong>{{ $payment->subscription?->starts_at?->format('d M Y') }}</strong> to <strong>{{ $payment->subscription?->ends_at?->format('d M Y') }}</strong>.</p>
                    <a href="{{ route('payments.invoice', $payment) }}" class="btn-primary mt-3">
                        <x-site.icon name="document" class="h-4 w-4" /> Download invoice {{ $payment->invoice_no }}
                    </a>
                </div>
            @else
                <div class="mt-6 rounded-lg bg-red-50 p-4 text-sm text-red-900">
                    <p class="font-semibold">We could not verify this payment.</p>
                    <p class="mt-1">Reason: {{ $payment->rejection_reason }}</p>
                    <a href="{{ route('checkout.show', $payment->plan) }}" class="btn-dark mt-3">Submit corrected details</a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
