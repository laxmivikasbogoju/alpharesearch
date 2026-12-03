<x-guest-layout>
    <x-slot name="title">Create account</x-slot>

    <h1 class="font-display text-2xl font-semibold text-ink-900">Create your account</h1>
    <p class="mt-1 text-sm text-ink-500">Next you'll complete KYC, a short risk profile and our agreements, then pay through CeFCoM.</p>

    @if ($intendedPlan)
        <p class="mt-4 rounded-lg border border-accent-200 bg-accent-50 px-3 py-2 text-sm text-accent-900">
            Selected plan: <strong>{{ $intendedPlan->name }}</strong> ({{ inr($intendedPlan->total_fee, 0) }} incl. GST / {{ $intendedPlan->duration_label }})
        </p>
    @endif
    <x-auth-session-status class="mt-4" :status="session('status') && ! $intendedPlan ? session('status') : null" />

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf
        <p class="text-sm text-ink-500">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>

        <div>
            <x-input-label for="name" required value="Full name (as per PAN)" />
            <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" maxlength="150" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" required :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="mobile" required value="Mobile number" />
            <x-text-input id="mobile" class="mt-1 block w-full" type="tel" inputmode="tel" name="mobile" :value="old('mobile')" required autocomplete="tel" placeholder="10-digit mobile" maxlength="15" />
            <x-input-error :messages="$errors->get('mobile')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" required :value="__('Password')" />
            <x-password-input id="password" name="password" required autocomplete="new-password" aria-describedby="password-help" />
            <p id="password-help" class="mt-1 text-xs text-ink-500">At least 10 characters, with letters and numbers.</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" required :value="__('Confirm Password')" />
            <x-password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div>
            <label class="flex items-start gap-2 text-sm text-ink-700">
                <input type="checkbox" name="risk_ack" value="1" required @checked(old('risk_ack')) class="mt-0.5 rounded border-sand-300 text-accent-700 focus:ring-accent-600">
                <span>I understand that investments in the securities market are subject to market risks and that {{ ra_setting('brand') }} does not offer assured returns.<span class="req" aria-hidden="true">*</span></span>
            </label>
            <x-input-error :messages="$errors->get('risk_ack')" class="mt-2" />
        </div>

        <x-primary-button class="w-full py-3">Create account</x-primary-button>
    </form>

    <p class="mt-6 border-t border-sand-200 pt-5 text-center text-sm text-ink-600">
        Already a client? <a href="{{ route('login') }}" class="font-semibold text-accent-700 hover:underline">Log in</a>
    </p>
</x-guest-layout>
