<x-onboarding.shell :step="$step" :steps="$steps" :progress="$progress" title="Risk profile"
    intro="These questions help us understand your capacity and willingness to take risk. Your risk category is shown on every research call so you can judge its suitability.">

    @if ($user->risk_category)
        <p class="mb-6 rounded-xl border border-sand-300 bg-sand/60 p-4 text-sm text-ink-700">
            Current risk category: <strong class="text-ink-900">{{ $user->risk_category->getLabel() }}</strong>. You can retake the questionnaire if your circumstances change; every response is kept on record.
        </p>
    @endif

    <form method="POST" action="{{ route('onboarding.risk.save') }}" class="space-y-7">
        @csrf
        <p class="text-sm text-ink-500">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>
        @foreach ($questions as $key => $q)
            <fieldset @error("answers.$key") aria-invalid="true" @enderror>
                <legend class="font-semibold text-ink-900">{{ $loop->iteration }}. {{ $q['label'] }}<span class="req" aria-hidden="true">*</span></legend>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($q['options'] as $value => [$label])
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-sand-300 bg-white px-3 py-2.5 text-sm text-ink-700 has-[:checked]:border-accent-600 has-[:checked]:bg-accent-50">
                            <input type="radio" name="answers[{{ $key }}]" value="{{ $value }}" required
                                   class="border-sand-300 text-accent-700 focus:ring-accent-600"
                                   @checked(old("answers.$key", $previous[$key] ?? null) === $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error("answers.$key")<p class="field-error">{{ $message }}</p>@enderror
            </fieldset>
        @endforeach

        <label class="flex items-start gap-2 border-t border-sand-200 pt-5 text-sm text-ink-700">
            <input type="checkbox" name="declaration" value="1" required class="mt-0.5 rounded border-sand-300 text-accent-700 focus:ring-accent-600">
            <span>I declare that the above information is true and complete, and I will inform {{ ra_setting('brand') }} if my financial situation changes.<span class="req" aria-hidden="true">*</span></span>
        </label>
        @error('declaration')<p class="field-error">{{ $message }}</p>@enderror

        <button type="submit" class="btn-primary">Save risk profile <x-site.icon name="arrow-right" class="h-4 w-4" /></button>
    </form>
</x-onboarding.shell>
