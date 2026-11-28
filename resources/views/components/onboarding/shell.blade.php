@props(['step', 'steps', 'progress', 'title', 'intro' => null])
@php $keys = array_keys($steps); @endphp
<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>

    <div class="container-site py-10">
        <nav aria-label="Onboarding progress">
            <ol class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach ($steps as $key => $label)
                    @php
                        $i = array_search($key, $keys);
                        $done = $progress[$key];
                        $current = $key === $step;
                    @endphp
                    <li>
                        <a href="{{ route('onboarding.'.$key) }}" @if ($current) aria-current="step" @endif
                           class="flex items-center gap-3 rounded-xl border px-3 py-2.5 text-sm {{ $current ? 'border-accent-600 bg-white ring-1 ring-accent-600' : 'border-sand-300 bg-white/60 hover:bg-white' }}">
                            <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full text-xs font-semibold {{ $done ? 'bg-accent-700 text-white' : ($current ? 'bg-ink-900 text-white' : 'bg-sand text-ink-600') }}">
                                @if ($done)
                                    <x-site.icon name="check" class="h-4 w-4" /><span class="sr-only">Completed:</span>
                                @else
                                    {{ $i + 1 }}
                                @endif
                            </span>
                            <span class="font-medium {{ $current ? 'text-ink-900' : 'text-ink-600' }}">{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="mx-auto mt-8 max-w-2xl">
            <h1 class="font-display text-3xl font-semibold text-ink-900">{{ $title }}</h1>
            @if ($intro)
                <p class="mt-2 text-ink-600">{{ $intro }}</p>
            @endif

            @if (session('status'))
                <div class="mt-5 rounded-lg border border-accent-200 bg-accent-50 px-4 py-3 text-sm text-accent-900" role="status">{{ session('status') }}</div>
            @endif

            <div class="card mt-6 p-6 sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </div>
</x-app-layout>
