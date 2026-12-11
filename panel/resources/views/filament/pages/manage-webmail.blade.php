<x-filament-panels::page>
    @php
        $clients = $this->getClients();
        $selected = $clients[$activeTab] ?? $clients['snappymail'];
        $addons = $this->getAddonsForClient($selected['id'], $selected['version']);
    @endphp

    <div class="space-y-6">
        {{-- 1-Click Webmail & Groupware Switch Cards --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;">
            @foreach ($clients as $c)
                <x-filament::section compact>
                    <div class="space-y-3">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                            <div>
                                <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ $c['name'] }}</div>
                                <div style="font-size:11px;" class="font-mono text-gray-500 mt-0.5">
                                    {{ $c['installed'] ? 'Installiert · v' . $c['version'] : 'Nicht installiert' }} · {{ $c['ram'] }}
                                </div>
                            </div>
                            <x-filament::badge size="sm" :color="$c['active'] ? 'success' : ($c['installed'] ? 'info' : 'gray')">
                                {{ $c['active'] ? 'Aktiv (/webmail)' : ($c['installed'] ? 'Bereit' : 'Verfügbar') }}
                            </x-filament::badge>
                        </div>

                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $c['tagline'] }}</p>

                        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding-top:4px;">
                            @if ($c['active'])
                                <x-filament::button tag="a" href="/webmail" target="_blank" size="xs" color="success" icon="heroicon-m-arrow-top-right-on-square">
                                    Webmail öffnen
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    size="xs"
                                    color="primary"
                                    icon="heroicon-m-arrows-right-left"
                                    wire:click="switchWebmail('{{ $c['id'] }}')"
                                    wire:confirm="Auf {{ $c['name'] }} umschalten (installiert fehlende Pakete und konfiguriert /webmail neu)?"
                                >
                                    {{ $c['installed'] ? 'Auf /webmail umschalten' : 'Installieren & aktivieren' }}
                                </x-filament::button>
                            @endif

                            <x-filament::button
                                size="xs"
                                color="gray"
                                :outlined="$activeTab !== $c['id']"
                                wire:click="$set('activeTab', '{{ $c['id'] }}')"
                            >
                                Addons verwalten
                            </x-filament::button>
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        </div>

        {{-- Version-Checked Addon / Plugin Installer --}}
        <x-filament::section
            :heading="'Addon- & Plugin-Installer: ' . $selected['name']"
            :description="$selected['installed']
                ? 'Installierte Version: v' . $selected['version'] . ' — Kompatibilität jedes Plugins wird automatisch geprüft.'
                : $selected['name'] . ' ist aktuell nicht installiert. Klicke oben auf „Installieren & aktivieren“, um Addons zu verwalten.'"
            compact
        >
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:12px;">
                @foreach ($addons as $addon)
                    <div style="display:flex;flex-direction:column;justify-content:space-between;gap:10px;padding:12px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);" class="text-xs">
                        <div class="space-y-1.5">
                            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $addon['name'] }}</span>
                                <x-filament::badge size="sm" :color="$addon['installed'] ? 'success' : ($addon['compatible'] ? 'gray' : 'danger')">
                                    {{ $addon['installed'] ? 'Aktiv' : $addon['type'] }}
                                </x-filament::badge>
                            </div>
                            <p class="text-gray-500 dark:text-gray-400" style="font-size:11px;">{{ $addon['desc'] }}</p>
                            <div style="font-size:11px;" class="font-mono {{ $addon['compatible'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ $addon['compat_note'] }}
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                            <span style="font-size:10px;" class="font-mono text-gray-400">{{ $addon['package'] }}</span>
                            @if (! $selected['installed'])
                                <x-filament::badge size="sm" color="gray">Webmail nicht installiert</x-filament::badge>
                            @elseif ($addon['installed'])
                                <x-filament::button
                                    size="xs"
                                    color="danger"
                                    outlined
                                    wire:click="manageAddon('{{ $selected['id'] }}', '{{ $addon['slug'] }}', 'remove')"
                                    wire:confirm="Addon „{{ $addon['name'] }}“ wirklich entfernen?"
                                >
                                    Entfernen
                                </x-filament::button>
                            @elseif (! $addon['compatible'])
                                <x-filament::badge size="sm" color="danger">Inkompatibel</x-filament::badge>
                            @else
                                <x-filament::button
                                    size="xs"
                                    color="success"
                                    wire:click="manageAddon('{{ $selected['id'] }}', '{{ $addon['slug'] }}', 'install')"
                                >
                                    Installieren
                                </x-filament::button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
