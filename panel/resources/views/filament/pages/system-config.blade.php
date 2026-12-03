<x-filament-panels::page>
    <form wire:submit="save" class="space-y-4">
        <div>
            <label for="sys_ini_config" class="block text-sm font-medium mb-2">
                Global System / Interface Configuration (INI)
            </label>
            <textarea
                id="sys_ini_config"
                wire:model="config"
                rows="24"
                class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 p-3 font-mono text-xs"
            ></textarea>
        </div>

        <div>
            <x-filament::button type="submit">
                Save Configuration
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
