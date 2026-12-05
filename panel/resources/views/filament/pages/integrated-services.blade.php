<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex flex-wrap items-center gap-3">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Speichern
            </x-filament::button>
            <x-filament::button type="button" color="primary" outlined wire:click="syncBeszelUsers" icon="heroicon-o-users">
                RivoCP-Admins nach Beszel synchronisieren &amp; Registrierung sperren
            </x-filament::button>
            <x-filament::button type="button" color="gray" wire:click="rotateSecret('snappymail')" icon="heroicon-o-key">
                SnappyMail SSO-Secret rotieren
            </x-filament::button>
            <x-filament::button type="button" color="gray" wire:click="rotateSecret('beszel')" icon="heroicon-o-key">
                Beszel SSO-Secret rotieren
            </x-filament::button>
            <x-filament::button type="button" color="info" wire:click="syncBeszelUsers" icon="heroicon-o-users">
                RivoCP-Admins nach Beszel syncen &amp; Registrierung sperren
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
