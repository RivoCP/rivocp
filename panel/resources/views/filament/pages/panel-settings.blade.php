@php use App\Support\RivoLang; @endphp

<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-o-check">
                {{ RivoLang::label('Einstellungen speichern', 'Save Settings') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
