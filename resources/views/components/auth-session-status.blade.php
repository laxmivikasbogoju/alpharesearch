@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-accent-200 bg-accent-50 px-3 py-2 text-sm font-medium text-accent-900']) }}>
        {{ $status }}
    </div>
@endif
