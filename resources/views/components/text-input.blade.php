@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-sand-300 bg-white text-ink-900 placeholder:text-ink-300 focus:border-accent-600 focus:ring-accent-600 rounded-lg shadow-sm disabled:bg-sand disabled:text-ink-500']) }}>
