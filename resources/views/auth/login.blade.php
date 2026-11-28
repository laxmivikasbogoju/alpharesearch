<x-guest-layout>
    <x-slot name="title">Client Login</x-slot>

    <h1 class="font-display text-2xl font-semibold text-ink-900">Client Login</h1>
    <p class="mt-1 text-sm text-ink-500">Access your research dashboard, payments and KYC.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a class="text-sm font-medium text-accent-700 hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
                @endif
            </div>
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex items-center gap-2">
            <input id="remember_me" type="checkbox" class="rounded border-sand-300 text-accent-700 focus:ring-accent-600" name="remember">
            <span class="text-sm text-ink-600">Keep me signed in on this device</span>
        </label>

        <x-primary-button class="w-full py-3">Log in</x-primary-button>
    </form>

    <p class="mt-6 border-t border-sand-200 pt-5 text-center text-sm text-ink-600">
        New here? <a href="{{ route('register') }}" class="font-semibold text-accent-700 hover:underline">Create an account</a>
    </p>
    <p class="mt-3 flex items-start gap-2 text-xs text-ink-500">
        <x-site.icon name="lock" class="mt-0.5 h-4 w-4 flex-none" />
        For your security, every sign-in is recorded and accounts are locked for 15 minutes after 5 failed attempts. We will never ask for your password or OTP.
    </p>
</x-guest-layout>
