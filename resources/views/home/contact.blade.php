<section id="contact" class="scroll-mt-24 py-20" aria-labelledby="contact-title">
    <div class="container-site grid gap-10 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <p class="eyebrow">Contact &amp; Onboarding Desk</p>
            <h2 id="contact-title" class="section-title mt-2">Talk to us before you subscribe</h2>
            <p class="mt-4 text-ink-600">Questions about a plan, KYC or the CeFCoM payment process? Request a callback and our onboarding desk will reach out.</p>

            <dl class="mt-8 space-y-5 text-sm">
                <div class="flex gap-3">
                    <dt><x-site.icon name="map-pin" class="h-5 w-5 text-accent-700" /><span class="sr-only">Registered office</span></dt>
                    <dd class="text-ink-700">{{ ra_setting('office_address') }}</dd>
                </div>
                <div class="flex gap-3">
                    <dt><x-site.icon name="mail" class="h-5 w-5 text-accent-700" /><span class="sr-only">Email</span></dt>
                    <dd><a href="mailto:{{ ra_setting('email') }}" class="font-medium text-ink-800 hover:text-accent-700">{{ ra_setting('email') }}</a></dd>
                </div>
                <div class="flex gap-3">
                    <dt><x-site.icon name="phone" class="h-5 w-5 text-accent-700" /><span class="sr-only">Phone</span></dt>
                    <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', ra_setting('phone')) }}" class="font-medium text-ink-800 hover:text-accent-700">{{ ra_setting('phone') }}</a></dd>
                </div>
            </dl>

            <div class="mt-8 rounded-2xl border border-sand-300 bg-white p-5 text-sm">
                <p class="font-semibold text-ink-900">Compliance Officer</p>
                <p class="mt-1 text-ink-700">{{ ra_setting('compliance_officer.name') }}</p>
                <p class="mt-0.5"><a href="mailto:{{ ra_setting('compliance_officer.email') }}" class="text-accent-700 hover:underline">{{ ra_setting('compliance_officer.email') }}</a> · {{ ra_setting('compliance_officer.phone') }}</p>
            </div>
        </div>

        <div class="lg:col-span-7">
            <form method="POST" action="{{ route('leads.store') }}" class="card p-6 sm:p-8" novalidate aria-labelledby="callback-title">
                @csrf
                <h3 id="callback-title" class="font-display text-xl font-semibold text-ink-900">Request a callback</h3>

                @if (session('lead_status'))
                    <div class="mt-4 flex gap-2 rounded-lg border border-accent-200 bg-accent-50 px-4 py-3 text-sm text-accent-900" role="status">
                        <x-site.icon name="check-circle" class="h-5 w-5 flex-none" /> {{ session('lead_status') }}
                    </div>
                @endif
                @error('lead')
                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>
                @enderror

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="lead-name" class="field-label">Full name <span class="text-red-700" aria-hidden="true">*</span></label>
                        <input id="lead-name" name="name" type="text" autocomplete="name" required maxlength="100" value="{{ old('name') }}" class="field-input" @error('name') aria-invalid="true" aria-describedby="lead-name-error" @enderror>
                        @error('name')<p id="lead-name-error" class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="lead-phone" class="field-label">Mobile number <span class="text-red-700" aria-hidden="true">*</span></label>
                        <input id="lead-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required maxlength="15" value="{{ old('phone') }}" placeholder="10-digit mobile" class="field-input" @error('phone') aria-invalid="true" aria-describedby="lead-phone-error" @enderror>
                        @error('phone')<p id="lead-phone-error" class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="lead-email" class="field-label">Email <span class="font-normal text-ink-400">(optional)</span></label>
                        <input id="lead-email" name="email" type="email" autocomplete="email" maxlength="150" value="{{ old('email') }}" class="field-input" @error('email') aria-invalid="true" aria-describedby="lead-email-error" @enderror>
                        @error('email')<p id="lead-email-error" class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="lead-plan" class="field-label">Plan of interest</label>
                        <select id="lead-plan" name="plan_id" class="field-input">
                            <option value="">Not sure yet</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} ({{ $plan->segment_label }})</option>
                            @endforeach
                        </select>
                        @error('plan_id')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="lead-message" class="field-label">Message <span class="font-normal text-ink-400">(optional)</span></label>
                        <textarea id="lead-message" name="message" rows="3" maxlength="1000" class="field-input" placeholder="Preferred time to call, questions…">{{ old('message') }}</textarea>
                        @error('message')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    {{-- Honeypot: hidden from humans and assistive tech --}}
                    <div class="absolute -left-[10000px] h-px w-px overflow-hidden" aria-hidden="true">
                        <label for="lead-website">Leave this field empty</label>
                        <input id="lead-website" name="{{ \App\Http\Requests\StoreLeadRequest::HONEYPOT }}" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="flex items-start gap-3 text-sm text-ink-700">
                            <input type="checkbox" name="consent" value="1" @checked(old('consent')) class="mt-0.5 h-4 w-4 rounded border-sand-300 text-accent-700 focus:ring-accent-600" @error('consent') aria-invalid="true" @enderror>
                            <span>I agree that {{ ra_setting('brand') }} may contact me by phone, SMS, WhatsApp or email about its research services. I understand that no assured returns are offered. See the <a href="{{ route('pages.privacy') }}" class="text-accent-700 underline">Privacy Policy</a>.</span>
                        </label>
                        @error('consent')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <button type="submit" class="btn-primary mt-6 w-full py-3 sm:w-auto sm:px-8">Request callback</button>
            </form>
        </div>
    </div>
</section>
