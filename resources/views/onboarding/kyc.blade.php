@use('App\Enums\KraStatus')
<x-onboarding.shell :step="$step" :steps="$steps" :progress="$progress" title="KYC via KRA"
    intro="SEBI requires every fee-paying client's KYC to be verified with a KYC Registration Agency (KRA). We only need your PAN; we look up your existing KYC record.">

    @if ($user->hasSubmittedKyc())
        @php $status = $user->kra_status; @endphp
        <div @class([
            'mb-6 rounded-xl border p-4 text-sm',
            'border-accent-200 bg-accent-50 text-accent-900' => $status === KraStatus::Verified,
            'border-amber-200 bg-amber-50 text-amber-900' => $status === KraStatus::Pending,
            'border-red-200 bg-red-50 text-red-900' => in_array($status, [KraStatus::Rejected, KraStatus::NotFound], true),
        ]) role="status">
            <p class="font-semibold">KYC status: {{ $status->getLabel() }} · PAN {{ $user->masked_pan }}</p>
            @if ($status === KraStatus::Pending)
                <p class="mt-1">Our compliance team is verifying your PAN on the KRA portal, usually within one working day. You can continue with the next steps meanwhile, and we'll email you when it's done.</p>
            @elseif ($status === KraStatus::Verified)
                <p class="mt-1">Your KYC is verified{{ $user->kra_checked_at ? ' on '.$user->kra_checked_at->format('d M Y') : '' }}.</p>
            @else
                <p class="mt-1">We could not verify your KYC.@if ($user->kra_remarks) Remarks: {{ $user->kra_remarks }}@endif</p>
                <p class="mt-1">If you have not completed KYC with any KRA, please complete it through a SEBI-registered intermediary (e.g. your broker or a mutual fund KYC), then resubmit your PAN below.</p>
            @endif
        </div>
    @endif

    @unless ($user->isKycVerified())
        <form method="POST" action="{{ route('onboarding.kyc.save') }}" class="space-y-5">
            @csrf
            <p class="text-sm text-ink-500">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>
            <div>
                <label for="pan" class="field-label">PAN (Permanent Account Number)<span class="req" aria-hidden="true">*</span></label>
                <input id="pan" name="pan" type="text" class="field-input font-mono uppercase tracking-widest" maxlength="10" required autocomplete="off" spellcheck="false"
                       value="{{ old('pan') }}" placeholder="ABCDE1234F" aria-describedby="pan-help">
                <p id="pan-help" class="mt-1 text-xs text-ink-500">Stored encrypted and shown masked (e.g. ABCDE****F).</p>
                @error('pan')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <label class="flex items-start gap-2 text-sm text-ink-700">
                <input type="checkbox" name="name_matches_pan" value="1" required class="mt-0.5 rounded border-sand-300 text-accent-700 focus:ring-accent-600" @checked(old('name_matches_pan'))>
                <span>I confirm that my name <strong>{{ $user->name }}</strong> matches my PAN, and I authorise {{ ra_setting('brand') }} to fetch my KYC record from a KRA.<span class="req" aria-hidden="true">*</span></span>
            </label>
            @error('name_matches_pan')<p class="field-error">{{ $message }}</p>@enderror

            <button type="submit" class="btn-primary">{{ $user->hasSubmittedKyc() ? 'Resubmit PAN' : 'Submit for verification' }} <x-site.icon name="arrow-right" class="h-4 w-4" /></button>
        </form>
    @else
        <a href="{{ route('onboarding.index') }}" class="btn-primary">Continue <x-site.icon name="arrow-right" class="h-4 w-4" /></a>
    @endunless
</x-onboarding.shell>
