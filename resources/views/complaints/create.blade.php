<x-app-layout>
    <x-slot name="title">Raise a complaint</x-slot>

    <div class="container-site max-w-2xl py-10">
        <a href="{{ route('complaints.index') }}" class="text-sm text-ink-500 hover:text-accent-700">← My complaints</a>
        <h1 class="mt-3 font-display text-3xl font-semibold text-ink-900">Raise a complaint</h1>
        <p class="mt-2 text-ink-600">You'll get a ticket number immediately. We aim to resolve complaints within {{ ra_setting('grievance.resolve_within_days') }} days.</p>

        <form method="POST" action="{{ route('complaints.store') }}" class="card mt-6 space-y-5 p-6 sm:p-8">
            @csrf
            <p class="text-sm text-ink-500">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>
            <div>
                <label for="category" class="field-label">Category<span class="req" aria-hidden="true">*</span></label>
                <select id="category" name="category" class="field-input" required>
                    <option value="">Select…</option>
                    @foreach ($categories as $v => $l)
                        <option value="{{ $v }}" @selected(old('category') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                @error('category')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="subject" class="field-label">Subject<span class="req" aria-hidden="true">*</span></label>
                <input id="subject" name="subject" type="text" maxlength="150" required class="field-input" value="{{ old('subject') }}">
                @error('subject')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="description" class="field-label">Describe the issue<span class="req" aria-hidden="true">*</span></label>
                <textarea id="description" name="description" rows="6" maxlength="5000" required class="field-input" placeholder="What happened, when, and what outcome you expect. Include payment reference or recommendation details if relevant.">{{ old('description') }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <p class="text-xs text-ink-500">Please don't include passwords, OTPs or full bank details.</p>
            <button type="submit" class="btn-primary">Submit complaint</button>
        </form>
    </div>
</x-app-layout>
