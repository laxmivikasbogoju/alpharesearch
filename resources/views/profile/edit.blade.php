<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-ink-900 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="card p-4 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="card p-4 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card p-4 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.other-sessions-form')
                </div>
            </div>

            <div class="card p-4 sm:p-8">
                <div class="max-w-xl text-sm text-ink-600">
                    <h2 class="text-lg font-medium text-ink-900">Close your account</h2>
                    <p class="mt-1">SEBI regulations require us to retain client records for at least five years, so accounts cannot be deleted online. To stop the service or close your account, email <a href="mailto:{{ ra_setting('email') }}" class="text-accent-700 underline">{{ ra_setting('email') }}</a> from your registered email address. Refunds follow our <a href="{{ route('pages.refund-policy') }}" class="text-accent-700 underline">Refund Policy</a>.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
