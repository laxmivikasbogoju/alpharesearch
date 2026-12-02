@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-accent-600 text-start text-base font-medium text-accent-800 bg-accent-50 focus:outline-none focus:text-accent-900 focus:bg-accent-100 focus:border-accent-800 transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-ink-600 hover:text-ink-800 hover:bg-sand hover:border-sand-300 focus:outline-none focus:text-ink-800 focus:bg-sand focus:border-sand-300 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
