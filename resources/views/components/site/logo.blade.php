@props(['class' => 'h-9 w-9'])
{{-- Original brand mark: an ascending line inside a rounded square. Replace with the RA's own logo. --}}
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <rect width="40" height="40" rx="10" fill="#121b2e" />
    <path d="M9 27.5 16 20l5 4.5L31 13" fill="none" stroke="#7ecdc1" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
    <circle cx="31" cy="13" r="2.4" fill="#faf9f5" />
</svg>
