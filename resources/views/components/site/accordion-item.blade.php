@props(['id', 'title', 'summary' => null, 'href' => null, 'open' => false])
<div x-data="accordion({{ $open ? 'true' : 'false' }})" class="border-b border-sand-300/80 last:border-b-0">
    <h3>
        <button type="button" id="{{ $id }}-button" aria-controls="{{ $id }}-panel"
                :aria-expanded="expanded.toString()" aria-expanded="{{ $open ? 'true' : 'false' }}"
                @click="toggle()"
                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left hover:bg-sand/50 sm:px-6">
            <span>
                <span class="block font-display text-lg font-semibold text-ink-900">{{ $title }}</span>
                @if ($summary)
                    <span class="mt-0.5 block text-sm text-ink-500">{{ $summary }}</span>
                @endif
            </span>
            <x-site.icon name="chevron-down" class="h-5 w-5 flex-none text-ink-500 transition-transform duration-200" ::class="expanded && 'rotate-180'" />
        </button>
    </h3>
    <div id="{{ $id }}-panel" role="region" aria-labelledby="{{ $id }}-button"
         x-show="expanded" x-collapse @unless($open) x-cloak @endunless>
        <div class="px-5 pb-6 sm:px-6">
            {{ $slot }}
            @if ($href)
                <p class="mt-4">
                    <a href="{{ $href }}" class="inline-flex items-center gap-1 text-sm font-semibold text-accent-700 hover:underline">
                        Open as a full page <x-site.icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </p>
            @endif
        </div>
    </div>
</div>
