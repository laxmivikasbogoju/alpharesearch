<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex items-center gap-4">
            <x-filament::button type="submit">Save settings</x-filament::button>
            <p class="text-sm text-gray-500">Blank fields use the value from <code>.env</code>. Changes appear on the website immediately and are recorded in the audit log.</p>
        </div>
    </form>
</x-filament-panels::page>
