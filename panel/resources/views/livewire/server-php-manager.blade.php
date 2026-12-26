<div class="space-y-5">
    {{-- Full-width wrapping PHP Version Switcher --}}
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

    {{-- Header Bar + 1-Click Presets + Save --}}
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border-radius:12px;border:1px solid rgba(148,163,184,0.22);background:rgba(148,163,184,0.04);">
        <div>
            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                PHP {{ $selectedVersion }} FPM Konfiguration
            </h4>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Live aus <code>/etc/php/{{ $selectedVersion }}/fpm/php.ini</code> &amp; <code>conf.d/*.ini</code> gelesen · Speichert in <code>99-rivocp-custom.ini</code>
            </p>
        </div>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            <x-filament::button size="xs" color="gray" outlined wire:click="applyPreset('cms')">
                Preset: CMS / WordPress
            </x-filament::button>
            <x-filament::button size="xs" color="gray" outlined wire:click="applyPreset('heavy')">
                Preset: Shop / Nextcloud
            </x-filament::button>
            <x-filament::button size="xs" color="warning" outlined wire:click="applyPreset('hardened')">
                Preset: Hardened
            </x-filament::button>
            <x-filament::button size="sm" color="primary" icon="heroicon-o-check" wire:click="saveIniSettings">
                php.ini speichern &amp; FPM neu laden
            </x-filament::button>
        </div>
    </div>

    {{-- 4 Clean, Perfectly Balanced 2×2 Category Cards (50/50 split, zero orphan gap) --}}
    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;">

        {{-- Karte 1: Speicher & Uploads --}}
        <div style="border:1px solid rgba(148,163,184,0.22);border-radius:12px;padding:16px;" class="space-y-3">
            <div style="border-bottom:1px solid rgba(148,163,184,0.16);padding-bottom:8px;">
                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
                    Speicher &amp; Datei-Uploads
                </h5>
                <p class="text-xs text-gray-500 dark:text-gray-400">RAM-Limit und maximale Upload-Größen für Formulare &amp; Medien.</p>
            </div>
            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
                <div>
                    <label class="block text-xs font-semibold mb-1">memory_limit</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="memoryLimit" placeholder="256M" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">Max. RAM pro PHP-Request</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">upload_max_filesize</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="uploadMaxFilesize" placeholder="64M" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">Max. Größe pro Datei</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">post_max_size</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="postMaxSize" placeholder="64M" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">Sollte ≥ upload_max_filesize sein</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">max_file_uploads</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="number" wire:model="maxFileUploads" min="1" max="500" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">Dateien pro Request</p>
                </div>
            </div>
        </div>

        {{-- Karte 2: Laufzeit, Limits & Zeitzone --}}
        <div style="border:1px solid rgba(148,163,184,0.22);border-radius:12px;padding:16px;" class="space-y-3">
            <div style="border-bottom:1px solid rgba(148,163,184,0.16);padding-bottom:8px;">
                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
                    Laufzeit, Eingabe-Limits &amp; Zeitzone
                </h5>
                <p class="text-xs text-gray-500 dark:text-gray-400">Timeouts, Formularfeld-Limit und Standard-Zeitzone.</p>
            </div>
            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
                <div>
                    <label class="block text-xs font-semibold mb-1">max_execution_time</label>
                    <x-filament::input.wrapper suffix="Sek.">
                        <x-filament::input type="number" wire:model="maxExecutionTime" min="10" max="3600" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">Max. Skript-Laufzeit</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">max_input_time</label>
                    <x-filament::input.wrapper suffix="Sek.">
                        <x-filament::input type="number" wire:model="maxInputTime" min="-1" max="3600" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">-1 = unbegrenzt</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">max_input_vars</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="number" wire:model="maxInputVars" min="1000" max="50000" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">GET/POST/Cookie-Felder</p>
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
                    <label class="block text-xs font-semibold mb-1">date.timezone</label>
                    <button
                        type="button"
                        x-on:click="open = !open; if (open) $nextTick(() => $refs.tzSearch.focus())"
                        style="width:100%;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 12px;border-radius:8px;border:1px solid rgba(148,163,184,0.38);background:var(--rivo-surface,transparent);font-size:13.5px;text-align:left;cursor:pointer;"
                        class="text-gray-900 dark:text-white"
                    >
                        <span x-text="selected || 'UTC'" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
                        <span style="opacity:0.6;font-size:11px;">▾</span>
                    </button>
                    <p class="text-[11px] text-gray-500 mt-1">IANA-Zeitzone (durchsuchbar)</p>

                    <div
                        x-show="open"
                        x-cloak
                        style="position:absolute;z-index:50;top:64px;left:0;right:0;border-radius:10px;border:1px solid rgba(148,163,184,0.35);background:var(--rivo-surface,#ffffff);box-shadow:0 12px 30px rgba(0,0,0,0.18);padding:8px;"
                        class="dark:bg-gray-900"
                    >
                        <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                            <x-filament::input
                                x-ref="tzSearch"
                                type="search"
                                x-model="search"
                                placeholder="Zeitzone suchen (z. B. Vienna, Berlin)..."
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
        </div>

        {{-- Karte 3: OPcache & Performance --}}
        <div style="border:1px solid rgba(148,163,184,0.22);border-radius:12px;padding:16px;" class="space-y-3">
            <div style="border-bottom:1px solid rgba(148,163,184,0.16);padding-bottom:8px;">
                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
                    OPcache &amp; Performance
                </h5>
                <p class="text-xs text-gray-500 dark:text-gray-400">Vorkompilierter PHP-Bytecode im RAM für maximale Geschwindigkeit.</p>
            </div>
            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;align-items:start;">
                <div>
                    <label class="block text-xs font-semibold mb-1">opcache.enable</label>
                    <label style="display:flex;align-items:center;gap:8px;padding:7px 12px;border-radius:8px;border:1px solid rgba(148,163,184,0.38);cursor:pointer;height:38px;">
                        <x-filament::input.checkbox wire:model="opcacheEnable" />
                        <span class="text-xs font-medium text-gray-900 dark:text-white">Aktiviert</span>
                    </label>
                    <p class="text-[11px] text-gray-500 mt-1">Bytecode-Cache (empfohlen)</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">opcache.memory_consumption</label>
                    <x-filament::input.wrapper suffix="MB">
                        <x-filament::input type="number" wire:model="opcacheMemory" min="32" max="2048" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">Empfohlen: 128–256 MB</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">opcache.max_accelerated_files</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="number" wire:model="opcacheMaxFiles" min="1000" max="100000" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">Max. gecachte PHP-Dateien</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">opcache.revalidate_freq</label>
                    <x-filament::input.wrapper suffix="Sek.">
                        <x-filament::input type="number" wire:model="opcacheRevalidateFreq" min="0" max="3600" />
                    </x-filament::input.wrapper>
                    <p class="text-[11px] text-gray-500 mt-1">Prüfintervall für Dateiänderungen</p>
                </div>
            </div>
        </div>

        {{-- Karte 4: Sicherheit & Fehlerbehandlung --}}
        <div style="border:1px solid rgba(148,163,184,0.22);border-radius:12px;padding:16px;" class="space-y-3">
            <div style="border-bottom:1px solid rgba(148,163,184,0.16);padding-bottom:8px;">
                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
                    Sicherheit &amp; Fehlerbehandlung
                </h5>
                <p class="text-xs text-gray-500 dark:text-gray-400">Gesperrte Systemfunktionen und Fehlerausgabe im Browser.</p>
            </div>
            <label style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:8px;border:1px solid rgba(148,163,184,0.2);cursor:pointer;">
                <x-filament::input.checkbox wire:model="displayErrors" style="margin-top:2px;" />
                <div>
                    <div class="text-xs font-semibold text-gray-900 dark:text-white">display_errors</div>
                    <div class="text-[11px] text-gray-500">PHP-Fehler direkt im Browser anzeigen (auf Produktionsservern deaktiviert lassen)</div>
                </div>
            </label>
            <div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px;">
                    <label class="block text-xs font-semibold">disable_functions (kommagetrennt)</label>
                    <button
                        type="button"
                        wire:click="fillRecommendedDisableFunctions"
                        class="text-[11px] font-semibold text-primary-600 dark:text-primary-400 hover:underline"
                        style="background:transparent;border:0;cursor:pointer;padding:0;"
                    >
                        Standard einfügen
                    </button>
                </div>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="disableFunctions" placeholder="exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,show_source" />
                </x-filament::input.wrapper>
                <p class="text-[11px] text-gray-500 mt-1">Blockiert gefährliche Shell-Ausführungsfunktionen für PHP-FPM.</p>
            </div>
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
            @foreach($allInstalledCatalog as $extKey => $meta)
                <x-filament::badge color="success" size="sm">
                    {{ $extKey }}@if(! empty($meta['version'])) · v{{ $meta['version'] }}@endif
                </x-filament::badge>
            @endforeach
        </div>
    </div>

    {{-- Dedicated Modal Window with Visual Break between Installed & Available + Version Badges --}}
    <x-filament::modal id="php-extensions-modal-{{ $this->getId() }}" width="4xl">
        <x-slot name="heading">
            PHP {{ $selectedVersion }} Extensions verwalten ({{ $installedExtensionsCount }} / {{ $totalExtensions }} aktiv)
        </x-slot>

        <x-slot name="description">
            Wähle per Checkbox alle gewünschten Extensions für PHP {{ $selectedVersion }} aus. Es werden ausschließlich Pakete angezeigt, die für PHP {{ $selectedVersion }} verfügbar sind.
        </x-slot>

        <div class="space-y-4">
            {{-- Search & Filter --}}
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                <div style="flex:1;min-width:220px;max-width:360px;">
                    <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                        <x-filament::input type="search" wire:model.live.debounce.200ms="extSearch" placeholder="Extension oder Version suchen (z. B. imagick, swoole, redis...)" />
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
                        Zum Installieren ({{ max(0, $totalExtensions - $installedExtensionsCount) }})
                    </x-filament::button>
                </div>
            </div>

            <div style="max-height:56vh;overflow-y:auto;padding-right:4px;" class="space-y-5">
                {{-- Sektion 1: Bereits installiert --}}
                @if(count($installedCatalog) > 0)
                    <div class="space-y-2">
                        <div style="display:flex;align-items:center;gap:8px;padding-bottom:6px;border-bottom:1px solid rgba(16,185,129,0.28);">
                            <x-filament::badge color="success" size="sm">Installiert ({{ count($installedCatalog) }})</x-filament::badge>
                            <span class="text-xs text-gray-500 dark:text-gray-400">Haken entfernen, um eine Extension zu deinstallieren</span>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:8px;">
                            @foreach($installedCatalog as $extKey => $meta)
                                <label style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:10px;cursor:pointer;border:1px solid rgba(16,185,129,0.38);background:rgba(16,185,129,0.05);">
                                    <x-filament::input.checkbox
                                        wire:model="selectedExtensions.{{ $extKey }}"
                                        style="margin-top:2px;flex-shrink:0;"
                                    />
                                    <div style="min-width:0;flex:1;">
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                                            <span class="text-xs font-semibold text-gray-900 dark:text-white">{{ $meta['label'] }}</span>
                                            @if(! empty($meta['version']))
                                                <span style="font-family:ui-monospace,monospace;font-size:10.5px;padding:1px 6px;border-radius:999px;background:rgba(16,185,129,0.16);color:#059669;white-space:nowrap;">v{{ $meta['version'] }}</span>
                                            @endif
                                        </div>
                                        <p style="margin-top:2px;font-size:11px;line-height:1.35;" class="text-gray-500 dark:text-gray-400">{{ $meta['desc'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Sektion 2: Klarer Break + Zum Installieren verfügbar --}}
                @if(count($availableCatalog) > 0)
                    <div class="space-y-2" style="{{ count($installedCatalog) > 0 ? 'padding-top:12px;border-top:2px dashed rgba(148,163,184,0.32);' : '' }}">
                        <div style="display:flex;align-items:center;gap:8px;padding-bottom:6px;border-bottom:1px solid rgba(148,163,184,0.22);">
                            <x-filament::badge color="info" size="sm">Zum Installieren verfügbar ({{ count($availableCatalog) }})</x-filament::badge>
                            <span class="text-xs text-gray-500 dark:text-gray-400">Haken setzen, um Extensions für PHP {{ $selectedVersion }} zu installieren</span>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:8px;">
                            @foreach($availableCatalog as $extKey => $meta)
                                <label style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:10px;cursor:pointer;border:1px solid rgba(148,163,184,0.22);">
                                    <x-filament::input.checkbox
                                        wire:model="selectedExtensions.{{ $extKey }}"
                                        style="margin-top:2px;flex-shrink:0;"
                                    />
                                    <div style="min-width:0;flex:1;">
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                                            <span class="text-xs font-semibold text-gray-900 dark:text-white">{{ $meta['label'] }}</span>
                                            @if(! empty($meta['version']))
                                                <span style="font-family:ui-monospace,monospace;font-size:10.5px;padding:1px 6px;border-radius:999px;background:rgba(148,163,184,0.16);color:#64748b;white-space:nowrap;">v{{ $meta['version'] }}</span>
                                            @endif
                                        </div>
                                        <p style="margin-top:2px;font-size:11px;line-height:1.35;" class="text-gray-500 dark:text-gray-400">{{ $meta['desc'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(count($installedCatalog) === 0 && count($availableCatalog) === 0)
                    <div class="text-xs text-gray-500 dark:text-gray-400" style="padding:20px;text-align:center;">
                        Keine passenden PHP-Extensions für PHP {{ $selectedVersion }} gefunden.
                    </div>
                @endif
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
