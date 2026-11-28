<section>
    <header>
        <h2 class="text-lg font-medium text-ink-900">Signed-in devices</h2>
        <p class="mt-1 text-sm text-ink-600">
            If you see a device you don't recognise, log it out and change your password. Sessions also end automatically after {{ config('ra.security.idle_timeout_minutes') }} minutes of inactivity.
        </p>
    </header>

    <ul class="mt-5 divide-y divide-sand-200 rounded-lg border border-sand-200">
        @foreach ($sessions as $s)
            <li class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                <div>
                    <p class="font-medium text-ink-800">{{ $s->device }}</p>
                    <p class="text-xs text-ink-500">{{ $s->ip ?? 'IP unknown' }} · last active {{ $s->last_active->diffForHumans() }}</p>
                </div>
                @if ($s->current)
                    <span class="rounded-full bg-accent-50 px-2.5 py-0.5 text-xs font-semibold text-accent-800">This device</span>
                @endif
            </li>
        @endforeach
    </ul>

    <form method="post" action="{{ route('profile.other-sessions.destroy') }}" class="mt-6 space-y-4">
        @csrf
        @method('delete')

        <div>
            <x-input-label for="other_sessions_password" value="Confirm your password" />
            <x-text-input id="other_sessions_password" name="password" type="password" class="mt-1 block w-full" autocomplete="current-password" required />
            <x-input-error :messages="$errors->otherSessions->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Log out other devices</x-primary-button>

            @if (session('status') === 'other-sessions-logged-out')
                <p class="text-sm text-accent-800">All other devices have been logged out.</p>
            @endif
        </div>
    </form>
</section>
