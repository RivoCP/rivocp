<div class="space-y-5">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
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
    <div class="space-y-3">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">php.ini Grenzwerte (PHP {{ $selectedVersion }} FPM)</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">Wird update-sicher als <code>99-rivocp-custom.ini</code> geschrieben und lädt <code>php{{ $selectedVersion }}-fpm</code> neu.</p>
            </div>
            <x-filament::button size="sm" color="primary" wire:click="saveIniSettings">
                php.ini anwenden
            </x-filament::button>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">
            <div>
                <label class="block text-xs font-medium mb-1">memory_limit</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="memoryLimit" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">upload_max_filesize</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="uploadMaxFilesize" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">post_max_size</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="postMaxSize" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">max_execution_time (s)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="maxExecutionTime" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">max_input_vars</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="maxInputVars" />
                </x-filament::input.wrapper>
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium mb-1">disable_functions (kommagetrennt)</label>
            <x-filament::input.wrapper>
                <x-filament::input type="text" wire:model="disableFunctions" />
            </x-filament::input.wrapper>
        </div>
    </div>

    {{-- 1-Click PHP Extensions Grid --}}
    <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:14px;display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px;">
        @foreach($catalog as $extKey => $meta)
            @php($isLoaded = in_array(strtolower($meta['module']), $loadedModules, true))
            <div style="display:flex;flex-direction:column;justify-content:space-between;gap:10px;padding:12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                    <div>
                        <div class="text-xs font-semibold text-gray-900 dark:text-white">{{ $meta['label'] }}</div>
                        <p style="margin-top:2px;font-size:11px;" class="text-gray-500 dark:text-gray-400">{{ $meta['desc'] }}</p>
                    </div>
                    <x-filament::badge size="sm" :color="$isLoaded ? 'success' : 'gray'">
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
