@php
    $home = route('home');
    $links = [
        ['About', $home.'#about', 'about'],
        ['Research Plans', $home.'#plans', 'plans'],
        ['Compliance', $home.'#compliance', 'compliance'],
        ['Contact', $home.'#contact', 'contact'],
    ];
    $sectionIds = array_column($links, 2);
@endphp
<header x-data="siteNav(@js($sectionIds))"@keydown.escape.window="close()" class="sticky top-0 z-40 border-b border-sand-300/60 bg-canvas/90 backdrop-blur supports-[backdrop-filter]:bg-canvas/75">
    <nav class="container-site flex h-16 items-center justify-between gap-4" aria-label="Primary">
        <a href="{{ $home }}" class="flex items-center gap-2.5 rounded-lg">
            <x-site.logo />
            <span class="flex flex-col leading-tight">
                <span class="font-display text-lg font-semibold text-ink-900">{{ ra_setting('brand') }}</span>
                <span class="text-[0.68rem] font-medium uppercase tracking-wider text-ink-500">Research Analyst</span>
            </span>
        </a>

        <ul class="hidden items-center gap-1 lg:flex">
            @foreach ($links as [$label, $href, $id])
                <li>
                    <a href="{{ $href }}"
                       :aria-current="active === '{{ $id }}' ? 'location' : null"
                       :class="active === '{{ $id }}' ? 'text-ink-900 after:!scale-x-100' : 'text-ink-700'"
                       class="relative block rounded-full px-3.5 py-2 text-sm font-medium transition-colors hover:bg-ink-900/5 hover:text-ink-900
                              after:absolute after:inset-x-3.5 after:bottom-1 after:h-0.5 after:origin-left after:scale-x-0 after:rounded-full after:bg-accent-700 after:transition-transform after:duration-300 after:content-['']">{{ $label }}</a>
                </li>
            @endforeach
        </ul>

        <div class="hidden items-center gap-2 lg:flex">
            @auth('web')
                <a href="{{ route('dashboard') }}" class="btn-primary">
                    <x-site.icon name="user" class="h-4 w-4" /> My Dashboard
                </a>
            @else
                <a href="{{ route('register') }}" class="btn-outline">Subscribe</a>
                <a href="{{ route('login') }}" class="btn-primary">
                    <x-site.icon name="login" class="h-4 w-4" /> Login
                </a>
            @endauth
        </div>

        <button type="button" class="btn-ghost -mr-2 px-3 lg:hidden" @click="toggle()"
                :aria-expanded="open.toString()" aria-controls="mobile-menu" aria-expanded="false">
            <span class="sr-only" x-text="open ? 'Close menu' : 'Open menu'">Open menu</span>
            <x-site.icon name="menu" class="h-6 w-6" x-show="!open" />
            <x-site.icon name="x" class="h-6 w-6" x-show="open" x-cloak />
        </button>
    </nav>

    <div id="mobile-menu" x-show="open" x-collapse x-cloak class="border-t border-sand-300/60 bg-canvas lg:hidden">
        <ul class="container-site flex flex-col gap-1 py-4">
            @foreach ($links as [$label, $href, $id])
                <li><a href="{{ $href }}" @click="close()"
                       :aria-current="active === '{{ $id }}' ? 'location' : null"
                       :class="active === '{{ $id }}' ? 'underline decoration-accent-700 decoration-2 underline-offset-8 text-ink-900' : ''"
                       class="block rounded-lg px-3 py-2.5 font-medium text-ink-800 hover:bg-ink-900/5">{{ $label }}</a></li>
            @endforeach
            <li class="mt-3 grid grid-cols-2 gap-2">
                @auth('web')
                    <a href="{{ route('dashboard') }}" class="btn-primary col-span-2">My Dashboard</a>
                @else
                    <a href="{{ route('register') }}" class="btn-outline">Subscribe</a>
                    <a href="{{ route('login') }}" class="btn-primary">Login</a>
                @endauth
            </li>
        </ul>
    </div>
</header>
