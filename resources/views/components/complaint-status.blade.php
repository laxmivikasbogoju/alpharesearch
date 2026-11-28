@props(['status'])
@php
    $classes = match ($status) {
        \App\Enums\ComplaintStatus::Resolved => 'bg-accent-50 text-accent-800 ring-accent-200',
        \App\Enums\ComplaintStatus::Closed => 'bg-sand text-ink-700 ring-sand-300',
        \App\Enums\ComplaintStatus::InProgress => 'bg-sky-50 text-sky-800 ring-sky-200',
        default => 'bg-amber-50 text-amber-900 ring-amber-200',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 $classes"]) }}>{{ $status->getLabel() }}</span>
