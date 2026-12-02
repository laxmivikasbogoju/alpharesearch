<x-filament-panels::page.simple>
    <form wire:submit="verify" class="space-y-5">
        <p class="text-sm text-gray-600 dark:text-gray-300">Enter the 6-digit code from your authenticator app, or one of your recovery codes.</p>

        <div>
            <label for="code" class="text-sm font-medium text-gray-950 dark:text-white">Authentication code</label>
            <x-filament::input.wrapper class="mt-1" :valid="! $errors->has('code')">
                <x-filament::input id="code" type="text" autocomplete="one-time-code" maxlength="20" wire:model="code" autofocus />
            </x-filament::input.wrapper>
            @error('code')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
        </div>

        <x-filament::button type="submit" class="w-full">Verify</x-filament::button>
    </form>

    <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="text-center">
        @csrf
        <button type="submit" class="text-sm text-gray-500 underline">Log out</button>
    </form>
</x-filament-panels::page.simple>
