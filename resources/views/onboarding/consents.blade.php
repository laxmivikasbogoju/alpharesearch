<x-onboarding.shell :step="$step" :steps="$steps" :progress="$progress" title="Agreements"
    intro="Please read each document and confirm. We record the version you accepted, the time and your IP address.">

    @if (session('risk_result'))
        <p class="mb-6 rounded-xl border border-accent-200 bg-accent-50 p-4 text-sm text-accent-900" role="status">{{ session('risk_result') }}</p>
    @endif

    <form method="POST" action="{{ route('onboarding.consents.save') }}" class="space-y-4">
        @csrf
        @foreach ($documents as $slug => $label)
            @php $page = $pages[$slug] ?? null; @endphp
            <div class="rounded-xl border border-sand-300 p-4">
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="accept[{{ $slug }}]" value="1" class="mt-1 rounded border-sand-300 text-accent-700 focus:ring-accent-600" @checked(old("accept.$slug"))>
                    <span class="text-sm text-ink-700">
                        I have read and accept the <strong class="text-ink-900">{{ $label }}</strong>
                        <span class="text-ink-500">(version {{ ltrim($versions[$slug], 'v') }})</span>.
                        <a href="{{ route('pages.'.$slug) }}" target="_blank" rel="noopener noreferrer" class="ml-1 inline-flex items-center gap-1 font-medium text-accent-700 underline">
                            Read document <x-site.icon name="external" class="h-3.5 w-3.5" /><span class="sr-only">(opens in a new tab)</span>
                        </a>
                    </span>
                </label>
                @error("accept.$slug")<p class="field-error ml-7">{{ $message }}</p>@enderror
            </div>
        @endforeach

        <button type="submit" class="btn-primary mt-2">I agree and finish <x-site.icon name="arrow-right" class="h-4 w-4" /></button>
    </form>
</x-onboarding.shell>
