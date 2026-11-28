<x-app-layout>
    <x-slot name="title">Complaint {{ $complaint->ticket_no }}</x-slot>

    <div class="container-site max-w-3xl py-10">
        <a href="{{ route('complaints.index') }}" class="text-sm text-ink-500 hover:text-accent-700">← My complaints</a>

        @if (session('status'))
            <div class="mt-4 rounded-lg border border-accent-200 bg-accent-50 px-4 py-3 text-sm text-accent-900" role="status">{{ session('status') }}</div>
        @endif

        <div class="card mt-4 p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-sm text-ink-500">{{ $complaint->ticket_no }}</p>
                    <h1 class="mt-1 font-display text-2xl font-semibold text-ink-900">{{ $complaint->subject }}</h1>
                    <p class="mt-1 text-sm text-ink-500">{{ \App\Models\Complaint::CATEGORIES[$complaint->category] ?? $complaint->category }} · received {{ $complaint->received_at->format('d M Y, h:i A') }}</p>
                </div>
                <x-complaint-status :status="$complaint->status" class="text-sm" />
            </div>

            <p class="mt-5 whitespace-pre-line text-sm text-ink-800">{{ $complaint->description }}</p>

            @if ($complaint->resolution)
                <div class="mt-6 rounded-lg bg-accent-50 p-4 text-sm text-accent-900">
                    <p class="font-semibold">Resolution{{ $complaint->resolved_at ? ' ('.$complaint->resolved_at->format('d M Y').')' : '' }}</p>
                    <p class="mt-1 whitespace-pre-line">{{ $complaint->resolution }}</p>
                </div>
            @endif

            <h2 class="mt-8 text-sm font-semibold text-ink-900">Progress</h2>
            <ol class="mt-3 space-y-4 border-l-2 border-sand-300 pl-5">
                @foreach ($complaint->updates as $u)
                    <li class="relative">
                        <span class="absolute -left-[1.6rem] top-1 h-3 w-3 rounded-full border-2 border-white bg-accent-600"></span>
                        <p class="text-xs text-ink-500">{{ $u->created_at->format('d M Y, h:i A') }}@if ($u->status) · <strong class="text-ink-700">{{ $u->status->getLabel() }}</strong>@endif</p>
                        <p class="mt-0.5 text-sm text-ink-800">{{ $u->note }}</p>
                    </li>
                @endforeach
            </ol>
        </div>

        <p class="mt-6 text-sm text-ink-600">
            Not resolved within {{ ra_setting('grievance.resolve_within_days') }} days, or unhappy with the outcome? Escalate to
            <a href="{{ config('ra.regulator.scores_url') }}" target="_blank" rel="noopener noreferrer" class="text-accent-700 underline">SEBI SCORES</a>, then
            <a href="{{ config('ra.regulator.smart_odr_url') }}" target="_blank" rel="noopener noreferrer" class="text-accent-700 underline">SMART ODR</a>.
        </p>
    </div>
</x-app-layout>
