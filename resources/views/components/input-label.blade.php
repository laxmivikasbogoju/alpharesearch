@props(['value', 'required' => false])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-ink-800']) }}>
    {{ $value ?? $slot }}@if ($required)<span class="req" aria-hidden="true">*</span>@endif
</label>
