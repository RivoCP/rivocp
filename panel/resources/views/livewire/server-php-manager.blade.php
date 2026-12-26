<div class="space-y-5">
    {{-- Full-width wrapping PHP Version Switcher (NO horizontal scrollbar!) --}}
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
            @foreach($installedVersions as $ver)
                <x-filament::button
                    size="sm"
                    :color="$selectedVersion === $ver ? 'primary' : 'gray'"
                    :outlined="$selectedVersion !== $ver"
                    icon="heroicon-o-code-bracket"
                    wire:click="selectVersion('{{ $ver }}')"
                >
                    PHP {{ $ver }}
                </x-filament::button>
            @endforeach
        </div>

        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <x-filament::badge color="success">
                {{ $installedExtensionsCount }} / {{ $totalExtensions }} Extensions aktiv
            </x-filament::badge>
            <x-filament::badge color="info">
                {{ count($loadedModules) }} Module geladen
            </x-filament::badge>
            <x-filament::button size="xs" color="gray" icon="heroicon-o-arrow-path" wire:click="selectVersion('{{ $selectedVersion }}')">
                INI neu einlesen
            </x-filament::button>
        </div>
    </div>

    {{-- Live php.ini Editor (gelesen direkt aus /etc/php/{ver}/fpm/php.ini + conf.d/*.ini) --}}
    <div style="border:1px solid rgba(148,163,184,0.22);border-radius:12px;padding:16px;" class="space-y-4">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;border-bottom:1px solid rgba(148,163,184,0.16);padding-bottom:12px;">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                    Aktive php.ini Werte (PHP {{ $selectedVersion }} FPM)
                </h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Live aus <code>/etc/php/{{ $selectedVersion }}/fpm/php.ini</code> &amp; <code>conf.d/*.ini</code> gelesen. Änderungen werden als <code>99-rivocp-custom.ini</code> gespeichert.
                </p>
            </div>
            <x-filament::button size="sm" color="primary" icon="heroicon-o-check" wire:click="saveIniSettings">
                php.ini speichern &amp; FPM neu laden
            </x-filament::button>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;">
            <div>
                <label class="block text-xs font-medium mb-1">memory_limit</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="memoryLimit" placeholder="256M" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">upload_max_filesize</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="uploadMaxFilesize" placeholder="64M" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">post_max_size</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="postMaxSize" placeholder="64M" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">max_file_uploads</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="maxFileUploads" min="1" max="500" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">max_execution_time (s)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="maxExecutionTime" min="10" max="3600" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">max_input_time (s)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="maxInputTime" min="-1" max="3600" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">max_input_vars</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="maxInputVars" min="1000" max="50000" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">opcache.memory (MB)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="opcacheMemory" min="32" max="2048" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">date.timezone</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="dateTimezone" placeholder="Europe/Berlin" />
                </x-filament::input.wrapper>
            </div>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:20px;padding:4px 2px;">
            <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">
                <x-filament::input.checkbox wire:model="opcacheEnable" />
                <span><strong>opcache.enable</strong> (Bytecode-Cache aktiv)</span>
            </label>
            <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">
                <x-filament::input.checkbox wire:model="displayErrors" />
                <span><strong>display_errors</strong> (Fehler im Browser anzeigen — nur Dev)</span>
            </label>
        </div>

        <div>
            <label class="block text-xs font-medium mb-1">disable_functions (kommagetrennt)</label>
            <x-filament::input.wrapper>
                <x-filament::input type="text" wire:model="disableFunctions" placeholder="exec,passthru,shell_exec,system,proc_open,popen" />
            </x-filament::input.wrapper>
        </div>
    </div>

    {{-- Search & Filter Bar for ALL available APT Extensions of PHP {{ $selectedVersion }} --}}
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
        <div style="flex:1;min-width:220px;max-width:360px;">
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input type="search" wire:model.live.debounce.250ms="extSearch" placeholder="Extension suchen (z. B. imagick, swoole, xdebug, redis...)" />
            </x-filament::input.wrapper>
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <x-filament::button size="xs" :color="$extFilter === 'all' ? 'primary' : 'gray'" :outlined="$extFilter !== 'all'" wire:click="$set('extFilter', 'all')">
                Alle ({{ $totalExtensions }})
            </x-filament::button>
            <x-filament::button size="xs" :color="$extFilter === 'installed' ? 'success' : 'gray'" :outlined="$extFilter !== 'installed'" wire:click="$set('extFilter', 'installed')">
                Installiert ({{ $installedExtensionsCount }})
            </x-filament::button>
            <x-filament::button size="xs" :color="$extFilter === 'available' ? 'info' : 'gray'" :outlined="$extFilter !== 'available'" wire:click="$set('extFilter', 'available')">
                Verfügbar ({{ max(0, $totalExtensions - $installedExtensionsCount) }})
            </x-filament::button>
        </div>
    </div>

    {{-- Dynamic Extensions Grid (every APT package available for PHP {{ $selectedVersion }}) --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:10px;max-height:460px;overflow-y:auto;padding-right:4px;">
        @forelse($catalog as $extKey => $meta)
            @php($isLoaded = ! empty($meta['installed']))
            <div style="display:flex;flex-direction:column;justify-content:space-between;gap:8px;padding:11px 13px;border-radius:10px;border:1px solid {{ $isLoaded ? 'rgba(16,185,129,0.35)' : 'rgba(148,163,184,0.22)' }};background:{{ $isLoaded ? 'rgba(16,185,129,0.04)' : 'transparent' }};">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                    <div>
                        <div class="text-xs font-semibold text-gray-900 dark:text-white">{{ $meta['label'] }}</div>
                        <p style="margin-top:2px;font-size:11px;line-height:1.35;" class="text-gray-500 dark:text-gray-400">{{ $meta['desc'] }}</p>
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
        @empty
            <div class="text-xs text-gray-500 dark:text-gray-400" style="grid-column:1/-1;padding:16px;text-align:center;">
                Keine passenden PHP-Extensions für PHP {{ $selectedVersion }} gefunden.
            </div>
        @endforelse
    </div>
</div>
