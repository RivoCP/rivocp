<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-filament::tabs>
            @foreach($installedVersions as $ver)
                <x-filament::tabs.item
                    :active="$selectedVersion === $ver"
                    wire:click="selectVersion('{{ $ver }}')"
                    icon="heroicon-o-code-bracket"
                >
                    PHP {{ $ver }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        <x-filament::badge color="info">
            {{ count($loadedModules) }} aktive Module in PHP {{ $selectedVersion }}
        </x-filament::badge>
    </div>

    {{-- php.ini Visual Quick-Tuner --}}
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">php.ini Grenzwerte (PHP {{ $selectedVersion }} FPM)</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">Wird update-sicher als <code>99-rivocp-custom.ini</code> geschrieben und lädt <code>php{{ $selectedVersion }}-fpm</code> neu.</p>
            </div>
            <x-filament::button size="sm" wire:click="saveIniSettings">
                php.ini anwenden
            </x-filament::button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">memory_limit</label>
                <input type="text" wire:model="memoryLimit" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">upload_max_filesize</label>
                <input type="text" wire:model="uploadMaxFilesize" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">post_max_size</label>
                <input type="text" wire:model="postMaxSize" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">max_execution_time (s)</label>
                <input type="number" wire:model="maxExecutionTime" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">max_input_vars</label>
                <input type="number" wire:model="maxInputVars" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">disable_functions (kommagetrennt)</label>
            <input type="text" wire:model="disableFunctions" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
        </div>
    </div>

    {{-- 1-Click PHP Extensions Grid --}}
    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
        @foreach($catalog as $extKey => $meta)
            @php($isLoaded = in_array(strtolower($meta['module']), $loadedModules, true))
            <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-3.5 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-gray-900 dark:text-white">{{ $meta['label'] }}</div>
                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">{{ $meta['desc'] }}</p>
                    </div>
                    <x-filament::badge :color="$isLoaded ? 'success' : 'gray'">
                        {{ $isLoaded ? 'Aktiv' : 'Verfügbar' }}
                    </x-filament::badge>
                </div>
                <div>
                    @if($isLoaded)
                        <x-filament::button size="xs" color="danger" outlined wire:click="toggleExtension('{{ $extKey }}', false)" wire:confirm="php{{ $selectedVersion }}-{{ $extKey }} wirklich entfernen?">
                            Entfernen
                        </x-filament::button>
                    @else
                        <x-filament::button size="xs" color="success" wire:click="toggleExtension('{{ $extKey }}', true)">
                            Installieren
                        </x-filament::button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
