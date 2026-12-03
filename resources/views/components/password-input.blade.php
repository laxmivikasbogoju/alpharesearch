{{--
    Password field with a show/hide (eye) toggle.
    Usage: <x-password-input id="password" name="password" required autocomplete="new-password" />
    Without JS it stays a normal password field (the toggle button is hidden until Alpine starts).
--}}
@props(['disabled' => false])

<div x-data="{ show: false }" class="relative mt-1">
    <input @disabled($disabled)
           type="password"
           :type="show ? 'text' : 'password'"
           {{ $attributes->merge(['class' => 'block w-full pr-11 border-sand-300 bg-white text-ink-900 placeholder:text-ink-300 focus:border-accent-600 focus:ring-accent-600 rounded-lg shadow-sm disabled:bg-sand disabled:text-ink-500']) }}>

    <button type="button" x-cloak
            @click="show = !show"
            :aria-pressed="show.toString()"
            :aria-label="show ? 'Hide password' : 'Show password'"
            :title="show ? 'Hide password' : 'Show password'"
            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-ink-500 hover:text-ink-900 focus-visible:ring-inset">
        {{-- eye --}}
        <svg x-show="!show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
            <circle cx="12" cy="12" r="3" />
        </svg>
        {{-- eye with slash --}}
        <svg x-show="show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-2.6 3.6" />
            <path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.5 7 10 7a10.4 10.4 0 0 0 5.4-1.6" />
            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
            <path d="m3 3 18 18" />
        </svg>
    </button>
</div>
