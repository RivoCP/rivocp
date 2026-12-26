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
            <div
                x-data="{
                    open: false,
                    search: '',
                    selected: @entangle('dateTimezone'),
                    all: @js($timezones),
                    get filtered() {
                        const q = this.search.trim().toLowerCase();
                        return q ? this.all.filter(t => t.toLowerCase().includes(q)).slice(0, 80) : this.all;
                    },
                    pick(tz) {
                        this.selected = tz;
                        this.open = false;
                        this.search = '';
                    }
                }"
                x-on:click.outside="open = false"
                x-on:keydown.escape.window="open = false"
                style="position:relative;"
            >
                <label class="block text-xs font-medium mb-1">date.timezone</label>
                <button
                    type="button"
                    x-on:click="open = !open; if (open) $nextTick(() => $refs.tzSearch.focus())"
                    style="width:100%;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 12px;border-radius:8px;border:1px solid rgba(148,163,184,0.38);background:var(--rivo-surface,transparent);font-size:13.5px;text-align:left;cursor:pointer;"
                    class="text-gray-900 dark:text-white"
                >
                    <span x-text="selected || 'UTC'" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
                    <span style="opacity:0.6;font-size:11px;">▾</span>
                </button>

                <div
                    x-show="open"
                    x-cloak
                    style="position:absolute;z-index:50;top:100%;left:0;right:0;margin-top:4px;border-radius:10px;border:1px solid rgba(148,163,184,0.35);background:var(--rivo-surface,#ffffff);box-shadow:0 12px 30px rgba(0,0,0,0.18);padding:8px;"
                    class="dark:bg-gray-900"
                >
                    <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                        <x-filament::input
                            x-ref="tzSearch"
                            type="search"
                            x-model="search"
                            placeholder="Zeitzone suchen (z. B. Vienna, Berlin, UTC)..."
                        />
                    </x-filament::input.wrapper>

                    <div style="max-height:220px;overflow-y:auto;margin-top:6px;display:flex;flex-direction:column;gap:2px;">
                        <template x-for="tz in filtered" :key="tz">
                            <button
                                type="button"
                                x-on:click="pick(tz)"
                                x-text="tz"
                                :style="tz === selected ? 'background:rgba(59,130,246,0.14);font-weight:600;' : ''"
                                style="width:100%;text-align:left;padding:6px 10px;border-radius:6px;border:0;background:transparent;font-size:12.5px;cursor:pointer;"
                                class="text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800"
                            ></button>
                        </template>
                        <div x-show="filtered.length === 0" class="text-xs text-gray-500" style="padding:8px;text-align:center;">
                            Keine passende Zeitzone gefunden
                        </div>
                    </div>
                </div>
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

    {{-- Compact Installed Extensions Overview + Button to open the Multi-Select Extensions Modal --}}
    <div style="border:1px solid rgba(148,163,184,0.22);border-radius:12px;padding:16px;" class="space-y-3">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                    PHP {{ $selectedVersion }} Extensions ({{ $installedExtensionsCount }} installiert · {{ $totalExtensions }} verfügbar)
                </h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Öffne das Extensions-Fenster, um mehrere PHP-Extensions per Checkbox gleichzeitig zu installieren oder zu entfernen.
                </p>
            </div>
            <x-filament::button
                size="sm"
                color="info"
                icon="heroicon-o-puzzle-piece"
                x-on:click="$dispatch('open-modal', { id: 'php-extensions-modal-{{ $this->getId() }}' })"
            >
                Extensions verwalten ({{ $totalExtensions }})
            </x-filament::button>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:6px;">
            @foreach($catalog as $extKey => $meta)
                @if(! empty($meta['installed']))
                    <x-filament::badge color="success" size="sm">{{ $extKey }}</x-filament::badge>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Dedicated Modal Window with Checkbox Multi-Select for ALL available APT Extensions --}}
    <x-filament::modal id="php-extensions-modal-{{ $this->getId() }}" width="4xl">
        <x-slot name="heading">
            PHP {{ $selectedVersion }} Extensions verwalten ({{ $installedExtensionsCount }} / {{ $totalExtensions }} aktiv)
        </x-slot>

        <x-slot name="description">
            Wähle per Checkbox alle gewünschten Extensions für PHP {{ $selectedVersion }} aus. Es werden nur Extensions angezeigt, die tatsächlich im APT-Repository für PHP {{ $selectedVersion }} existieren.
        </x-slot>

        <div class="space-y-4">
            {{-- Search & Filter --}}
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                <div style="flex:1;min-width:220px;max-width:360px;">
                    <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                        <x-filament::input type="search" wire:model.live.debounce.200ms="extSearch" placeholder="Extension suchen (z. B. imagick, swoole, xdebug, redis...)" />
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

            {{-- Checkbox Grid --}}
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(235px,1fr));gap:8px;max-height:55vh;overflow-y:auto;padding-right:4px;">
                @forelse($catalog as $extKey => $meta)
                    @php($isInstalled = ! empty($meta['installed']))
                    <label style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:10px;cursor:pointer;border:1px solid {{ $isInstalled ? 'rgba(16,185,129,0.38)' : 'rgba(148,163,184,0.22)' }};background:{{ $isInstalled ? 'rgba(16,185,129,0.05)' : 'transparent' }};">
                        <x-filament::input.checkbox
                            wire:model="selectedExtensions.{{ $extKey }}"
                            style="margin-top:2px;flex-shrink:0;"
                        />
                        <div style="min-width:0;flex:1;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                                <span class="text-xs font-semibold text-gray-900 dark:text-white">{{ $meta['label'] }}</span>
                                @if($isInstalled)
                                    <x-filament::badge size="sm" color="success">Aktiv</x-filament::badge>
                                @endif
                            </div>
                            <p style="margin-top:2px;font-size:11px;line-height:1.35;" class="text-gray-500 dark:text-gray-400">{{ $meta['desc'] }}</p>
                        </div>
                    </label>
                @empty
                    <div class="text-xs text-gray-500 dark:text-gray-400" style="grid-column:1/-1;padding:20px;text-align:center;">
                        Keine passenden PHP-Extensions für PHP {{ $selectedVersion }} gefunden.
                    </div>
                @endforelse
            </div>
        </div>

        <x-slot name="footerActions">
            <x-filament::button color="primary" icon="heroicon-o-check" wire:click="applySelectedExtensions">
                Auswahl anwenden (Installieren / Entfernen)
            </x-filament::button>
            <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'php-extensions-modal-{{ $this->getId() }}' })">
                Abbrechen
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</div>
