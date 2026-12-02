@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'field-input disabled:bg-sand disabled:text-ink-500']) }}>
