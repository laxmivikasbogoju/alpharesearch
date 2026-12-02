@php
    $links = [
        ['Research', route('dashboard'), request()->routeIs('dashboard')],
        ['Subscription', route('subscriptions.index'), request()->routeIs('subscriptions.*', 'plans.*', 'checkout.*')],
        ['Payments', route('payments.index'), request()->routeIs('payments.*')],
        ['Complaints', route('complaints.index'), request()->routeIs('complaints.*')],
        ['Profile & KYC', route('profile.kyc'), request()->routeIs('profile.*', 'onboarding.*')],
    ];
@endphp
<nav x-data="siteNav" @keydown.escape.window="close()" class="sticky top-0 z-40 border-b border-sand-300/60 bg-canvas/95 backdrop-blur" aria-label="Client portal">
    <div class="container-site flex h-16 items-center justify-between gap-4">
        <div class="flex items-center gap-8">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <x-site.logo />
                <span class="font-display text-lg font-semibold text-ink-900">{{ ra_setting('brand') }}</span>
            </a>
            <ul class="hidden items-center gap-1 md:flex">
                @foreach ($links as [$label, $href, $active])
                    <li>
                        <a href="{{ $href }}" @if ($active) aria-current="page" @endif
                           class="rounded-full px-3.5 py-2 text-sm font-medium {{ $active ? 'bg-ink-900 text-white' : 'text-ink-700 hover:bg-ink-900/5' }}">{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="hidden items-center gap-3 md:flex">
            <span class="text-sm text-ink-600">{{ Auth::user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-outline py-2">Log out</button>
            </form>
        </div>

        <button type="button" class="btn-ghost -mr-2 px-3 md:hidden" @click="toggle()" :aria-expanded="open.toString()" aria-controls="portal-menu">
            <span class="sr-only">Menu</span>
            <x-site.icon name="menu" class="h-6 w-6" x-show="!open" />
            <x-site.icon name="x" class="h-6 w-6" x-show="open" x-cloak />
        </button>
    </div>

    <div id="portal-menu" x-show="open" x-collapse x-cloak class="border-t border-sand-300/60 md:hidden">
        <ul class="container-site space-y-1 py-3">
            @foreach ($links as [$label, $href, $active])
                <li><a href="{{ $href }}" class="block rounded-lg px-3 py-2.5 font-medium {{ $active ? 'bg-ink-900 text-white' : 'text-ink-800 hover:bg-ink-900/5' }}">{{ $label }}</a></li>
            @endforeach
            <li class="border-t border-sand-200 pt-3">
                <p class="px-3 text-sm text-ink-500">{{ Auth::user()->name }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-2 px-3">
                    @csrf
                    <button type="submit" class="btn-outline w-full">Log out</button>
                </form>
            </li>
        </ul>
    </div>
</nav>
