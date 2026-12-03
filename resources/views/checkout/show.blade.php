<x-app-layout>
    <x-slot name="title">Checkout · {{ $plan->name }}</x-slot>

    <div class="container-site py-10">
        <a href="{{ route('plans.index') }}" class="text-sm text-ink-500 hover:text-accent-700">← All plans</a>
        <h1 class="mt-3 font-display text-3xl font-semibold text-ink-900">Subscribe to {{ $plan->name }}</h1>

        <div class="mt-8 grid gap-8 lg:grid-cols-12">
            {{-- Invoice summary --}}
            <aside class="lg:col-span-5 lg:order-2">
                <div class="card p-6 lg:sticky lg:top-24">
                    <h2 class="font-semibold text-ink-900">Invoice summary</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-ink-500">Plan</dt><dd class="text-right font-medium text-ink-900">{{ $plan->name }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-ink-500">Segment</dt><dd class="text-right text-ink-800">{{ $plan->segment_label }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-ink-500">Validity</dt><dd class="text-right text-ink-800">{{ $plan->duration_days }} days ({{ $plan->duration_label }})</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-ink-500">Starts</dt>
                            <dd class="text-right text-ink-800">{{ $renewalStartsAt ? 'After your current subscription ends ('.$renewalStartsAt->format('d M Y').')' : 'On the day your payment is verified' }}</dd></div>
                        <div class="flex justify-between gap-4 border-t border-sand-200 pt-2"><dt class="text-ink-500">Fee</dt><dd class="tabular-nums text-ink-800">{{ inr($quote['amount']) }}</dd></div>
                        @if ($quote['gst'] > 0)
                            <div class="flex justify-between gap-4"><dt class="text-ink-500">GST ({{ rtrim(rtrim(number_format($quote['gst_percent'], 2), '0'), '.') }}%)</dt><dd class="tabular-nums text-ink-800">{{ inr($quote['gst']) }}</dd></div>
                        @else
                            <div class="flex justify-between gap-4"><dt class="text-ink-500">GST</dt><dd class="text-ink-500">Not applicable</dd></div>
                        @endif
                        <div class="flex justify-between gap-4 border-t border-ink-900 pt-2 text-base"><dt class="font-semibold text-ink-900">Total payable</dt><dd class="font-semibold tabular-nums text-ink-900">{{ inr($quote['total']) }}</dd></div>
                    </dl>
                    <p class="mt-4 text-xs text-ink-500">Billed to {{ $user->name }} · PAN {{ $user->masked_pan }} · Risk profile: {{ $user->risk_category?->getLabel() }}</p>
                </div>
            </aside>

            <div class="space-y-6 lg:col-span-7 lg:order-1">
                @unless ($suitable)
                    <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-950" role="alert">
                        <p class="flex items-center gap-2 font-semibold"><x-site.icon name="alert" class="h-5 w-5" /> Suitability warning</p>
                        <p class="mt-2">This plan is designed for clients with an <strong>{{ $plan->min_risk_category->getLabel() }}</strong> risk profile. Your assessed risk profile is <strong>{{ $user->risk_category?->getLabel() ?? 'not assessed' }}</strong>, so this research may not be suitable for you.</p>
                        @if ($plan->segment === 'fno')
                            <p class="mt-2">{{ config('ra.regulator.fno_study_line') }}</p>
                        @endif
                        <p class="mt-2">You may still subscribe after acknowledging this warning below. You can also <a href="{{ route('onboarding.risk') }}" class="underline">retake the risk questionnaire</a> if your circumstances have changed.</p>
                    </div>
                @endunless

                {{-- Step 1: pay --}}
                <section class="card p-6" aria-labelledby="pay-title">
                    <p class="eyebrow">Step 1</p>
                    <h2 id="pay-title" class="mt-1 font-display text-xl font-semibold text-ink-900">How to pay via {{ $gateway->label() }}</h2>
                    @if ($context['instructionsHtml'])
                        <div class="cms-content mt-4 text-sm">{!! $context['instructionsHtml'] !!}</div>
                    @endif
                    <a href="{{ $context['payUrl'] }}" target="_blank" rel="noopener noreferrer" class="btn-primary mt-5">
                        Pay {{ inr($quote['total']) }} via {{ $gateway->label() }} <x-site.icon name="external" class="h-4 w-4" /><span class="sr-only">(opens in a new tab)</span>
                    </a>
                </section>

                {{-- Step 2: submit reference --}}
                <section class="card p-6" aria-labelledby="submit-title">
                    <p class="eyebrow">Step 2</p>
                    <h2 id="submit-title" class="mt-1 font-display text-xl font-semibold text-ink-900">Submit your payment details</h2>

                    <form method="POST" action="{{ route('checkout.store', $plan) }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                        @csrf
                        <p class="text-sm text-ink-500">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="reference_id" class="field-label">CeFCoM transaction / reference ID<span class="req" aria-hidden="true">*</span></label>
                                <input id="reference_id" name="reference_id" type="text" class="field-input font-mono uppercase" value="{{ old('reference_id') }}" required maxlength="64" autocomplete="off" spellcheck="false">
                                @error('reference_id')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="paid_on" class="field-label">Payment date<span class="req" aria-hidden="true">*</span></label>
                                <input id="paid_on" name="paid_on" type="date" class="field-input" value="{{ old('paid_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                                @error('paid_on')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="amount_paid" class="field-label">Amount paid (₹)<span class="req" aria-hidden="true">*</span></label>
                                <input id="amount_paid" name="amount_paid" type="number" step="0.01" min="0" class="field-input tabular-nums" value="{{ old('amount_paid', number_format($quote['total'], 2, '.', '')) }}" required>
                                @error('amount_paid')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="screenshot" class="field-label">Payment receipt / screenshot<span class="req" aria-hidden="true">*</span> <span class="font-normal text-ink-400">(JPG, PNG or PDF, max 2 MB)</span></label>
                                <input id="screenshot" name="screenshot" type="file" required accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                       class="mt-1 block w-full text-sm text-ink-700 file:mr-3 file:rounded-full file:border-0 file:bg-ink-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-ink-800">
                                @error('screenshot')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="client_remarks" class="field-label">Remarks <span class="font-normal text-ink-400">(optional)</span></label>
                                <textarea id="client_remarks" name="client_remarks" rows="2" maxlength="500" class="field-input">{{ old('client_remarks') }}</textarea>
                            </div>
                        </div>

                        @unless ($suitable)
                            <label class="flex items-start gap-2 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950">
                                <input type="checkbox" name="suitability_ack" value="1" required class="mt-0.5 rounded border-amber-400 text-accent-700 focus:ring-accent-600" @checked(old('suitability_ack'))>
                                <span>I understand that this plan is not aligned with my assessed risk profile ({{ $user->risk_category?->getLabel() }}), and I choose to subscribe at my own discretion and risk.<span class="req" aria-hidden="true">*</span></span>
                            </label>
                            @error('suitability_ack')<p class="field-error">{{ $message }}</p>@enderror
                        @endunless

                        <label class="flex items-start gap-2 text-sm text-ink-700">
                            <input type="checkbox" name="declaration" value="1" required class="mt-0.5 rounded border-sand-300 text-accent-700 focus:ring-accent-600" @checked(old('declaration'))>
                            <span>I confirm I paid this fee from a bank account in my own name through {{ $gateway->label() }}, and the details above are correct. I have read the <a href="{{ route('pages.mitc') }}" target="_blank" class="text-accent-700 underline">MITC</a> and <a href="{{ route('pages.refund-policy') }}" target="_blank" class="text-accent-700 underline">Refund Policy</a>.<span class="req" aria-hidden="true">*</span></span>
                        </label>
                        @error('declaration')<p class="field-error">{{ $message }}</p>@enderror

                        <button type="submit" class="btn-primary">Submit for verification</button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
