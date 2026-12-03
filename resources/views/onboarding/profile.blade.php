<x-onboarding.shell :step="$step" :steps="$steps" :progress="$progress" title="Personal details"
    intro="Enter your details exactly as they appear on your PAN. They are used for KYC and on your invoices.">

    @php $locked = $user->isKycVerified(); @endphp

    <form method="POST" action="{{ route('onboarding.profile.save') }}" class="space-y-5">
        @csrf
        <p class="text-sm text-ink-500">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>
        <div>
            <label for="name" class="field-label">Full name (as per PAN)<span class="req" aria-hidden="true">*</span></label>
            <input id="name" name="name" type="text" class="field-input" value="{{ old('name', $user->name) }}" required maxlength="150" autocomplete="name" @readonly($locked)>
            @if ($locked)<p class="mt-1 text-xs text-ink-500">Locked after KYC verification.</p>@endif
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="mobile" class="field-label">Mobile number<span class="req" aria-hidden="true">*</span></label>
                <input id="mobile" name="mobile" type="tel" inputmode="numeric" class="field-input" value="{{ old('mobile', $user->mobile) }}" required maxlength="15" autocomplete="tel">
                @if ($otpEnabled && $user->mobile_verified_at)
                    <p class="mt-1 flex items-center gap-1 text-xs text-accent-700"><x-site.icon name="check-circle" class="h-4 w-4" /> Verified</p>
                @endif
                @error('mobile')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="dob" class="field-label">Date of birth<span class="req" aria-hidden="true">*</span></label>
                <input id="dob" name="dob" type="date" class="field-input" value="{{ old('dob', $user->dob) }}" required max="{{ now()->subYears(18)->toDateString() }}" autocomplete="bday">
                @error('dob')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="address" class="field-label">Residential address<span class="req" aria-hidden="true">*</span></label>
            <textarea id="address" name="address" rows="3" class="field-input" required maxlength="500" autocomplete="street-address">{{ old('address', $user->address) }}</textarea>
            @error('address')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="field-label">Email</label>
            <p class="mt-1 text-sm text-ink-700">{{ $user->email }} <a href="{{ route('profile.edit') }}" class="ml-2 text-accent-700 underline">Change</a></p>
        </div>

        <p class="flex gap-2 text-xs text-ink-500"><x-site.icon name="lock" class="h-4 w-4 flex-none" /> Your date of birth and address are stored encrypted.</p>

        <button type="submit" class="btn-primary">Save and continue <x-site.icon name="arrow-right" class="h-4 w-4" /></button>
    </form>

    @if ($otpEnabled && $user->hasCompletedProfile() && ! $user->mobile_verified_at)
        <div class="mt-8 border-t border-sand-200 pt-6" id="otp">
            <h2 class="font-semibold text-ink-900">Verify your mobile number</h2>
            <p class="mt-1 text-sm text-ink-600">
                @if (session('otp_sent')) We've sent a 6-digit code to {{ $user->mobile }}. @else Request a code to verify {{ $user->mobile }}. @endif
            </p>
            <form method="POST" action="{{ route('onboarding.otp.verify') }}" class="mt-4 flex flex-wrap items-start gap-3">
                @csrf
                <div>
                    <label for="otp-code" class="sr-only">6-digit code</label>
                    <input id="otp-code" name="otp" type="text" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" class="field-input mt-0 w-40 tracking-[0.3em]" placeholder="••••••">
                    @error('otp')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary">Verify</button>
            </form>
            <form method="POST" action="{{ route('onboarding.otp.resend') }}" class="mt-3">
                @csrf
                <button type="submit" class="text-sm font-medium text-accent-700 underline">Send a new code</button>
            </form>
        </div>
    @endif
</x-onboarding.shell>
