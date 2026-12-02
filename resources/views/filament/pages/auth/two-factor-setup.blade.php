<x-filament-panels::page.simple>
    @if ($recoveryCodes)
        <div class="space-y-4">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Save these recovery codes somewhere safe (e.g. a password manager). Each code works <strong>once</strong> if you lose access to your authenticator app. They will not be shown again.
            </p>
            <ul class="grid grid-cols-2 gap-2 rounded-lg bg-gray-50 p-4 font-mono text-sm dark:bg-white/5">
                @foreach ($recoveryCodes as $c)
                    <li>{{ $c }}</li>
                @endforeach
            </ul>
            <x-filament::button wire:click="continueToPanel" class="w-full">I have saved my codes. Continue</x-filament::button>
        </div>
    @elseif ($enabled)
        <div class="space-y-4">
            <p class="text-sm text-gray-600 dark:text-gray-300">Two-factor authentication is active on your account.</p>
            <x-filament::button color="gray" wire:click="regenerate" wire:confirm="Old recovery codes will stop working. Continue?">Regenerate recovery codes</x-filament::button>
            <x-filament::button wire:click="continueToPanel">Back to dashboard</x-filament::button>
        </div>
    @else
        <form wire:submit="enable" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Admin accounts require two-factor authentication. Scan this QR code with Google Authenticator, Microsoft Authenticator or Authy, then enter the 6-digit code.
            </p>
            <div class="flex justify-center rounded-lg bg-white p-3">{!! $qr !!}</div>
            <p class="text-center text-xs text-gray-500">Can't scan? Enter this key manually:<br><span class="select-all font-mono text-sm tracking-wider text-gray-800 dark:text-gray-200">{{ trim(chunk_split($secret, 4, ' ')) }}</span></p>

            <div>
                <label for="code" class="text-sm font-medium text-gray-950 dark:text-white">6-digit code</label>
                <x-filament::input.wrapper class="mt-1" :valid="! $errors->has('code')">
                    <x-filament::input id="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" wire:model="code" autofocus />
                </x-filament::input.wrapper>
                @error('code')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>

            <x-filament::button type="submit" class="w-full">Enable two-factor authentication</x-filament::button>
        </form>
    @endif

    <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="text-center">
        @csrf
        <button type="submit" class="text-sm text-gray-500 underline">Log out</button>
    </form>
</x-filament-panels::page.simple>
