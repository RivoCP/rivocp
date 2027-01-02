<x-filament-panels::page>
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1rem;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
            <x-filament::badge :color="$isConfigured ? 'success' : 'gray'">
                {{ $isConfigured ? \App\Support\RivoLang::label('Verbunden', 'Connected') : \App\Support\RivoLang::label('Nicht konfiguriert', 'Not configured') }}
            </x-filament::badge>
            <x-filament::badge color="info">
                {{ $deploymentMode === 'local_docker' ? \App\Support\RivoLang::label('Lokaler Docker-Container', 'Local Docker Container') : \App\Support\RivoLang::label('Externe / Zentrale Instanz', 'External / Central Instance') }}
            </x-filament::badge>
            @if ($baseUrl !== '')
                <span style="font-size: 0.8125rem; color: var(--gray-500, #71717a); font-family: monospace;">{{ $baseUrl }}</span>
            @endif
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
            <x-filament::button type="button" color="gray" wire:click="toggleSettings" icon="heroicon-o-cog-6-tooth">
                {{ $showSettings ? \App\Support\RivoLang::label('Einstellungen ausblenden', 'Hide Settings') : \App\Support\RivoLang::label('Einstellungen', 'Settings') }}
            </x-filament::button>
            @if ($baseUrl !== '')
                <x-filament::button type="button" color="gray" wire:click="testConnection" icon="heroicon-o-signal">
                    {{ \App\Support\RivoLang::label('Verbindung testen', 'Test Connection') }}
                </x-filament::button>
                <x-filament::button tag="a" :href="$baseUrl" target="_blank" rel="noopener noreferrer" icon="heroicon-o-arrow-top-right-on-square">
                    {{ \App\Support\RivoLang::label('In neuem Tab öffnen', 'Open in New Tab') }}
                </x-filament::button>
            @endif
        </div>
    </div>

    @if ($showSettings)
        <div style="margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('CrowdSec Web UI Addon-Konfiguration', 'CrowdSec Web UI Addon Configuration') }}</x-slot>
                <x-slot name="description">
                    {{ \App\Support\RivoLang::label(
                        'Verbinde deine zentrale CrowdSec Web UI (z. B. gOOvER/crowdsec-web-ui auf Dokploy) oder deploye sie per 1-Klick lokal per Docker.',
                        'Connect your central CrowdSec Web UI (e.g. gOOvER/crowdsec-web-ui on Dokploy) or deploy it locally via 1-click Docker.'
                    ) }}
                </x-slot>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                            {{ \App\Support\RivoLang::label('Betriebsmodus', 'Deployment Mode') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="deploymentMode">
                                <option value="external">{{ \App\Support\RivoLang::label('Externe / Zentrale Instanz verbinden', 'Connect External / Central Instance') }}</option>
                                <option value="local_docker">{{ \App\Support\RivoLang::label('Lokal auf diesem Server per Docker deployen', 'Deploy Locally via Docker') }}</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                            {{ \App\Support\RivoLang::label('Ziel-Server', 'Target Server') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model="serverId">
                                @foreach ($serverOptions as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                            {{ \App\Support\RivoLang::label('CrowdSec Web UI URL', 'CrowdSec Web UI URL') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="url" wire:model="baseUrl" placeholder="https://crowdsec.example.com" />
                        </x-filament::input.wrapper>
                    </div>

                    @if ($deploymentMode === 'external')
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                                {{ \App\Support\RivoLang::label('Fleet-Enrollment-Token (optional)', 'Fleet Enrollment Token (optional)') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="password" wire:model="enrollmentToken" autocomplete="new-password" placeholder="cswui_enroll_..." />
                            </x-filament::input.wrapper>
                        </div>
                    @else
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                                {{ \App\Support\RivoLang::label('Docker-Image', 'Docker Image') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="text" wire:model="dockerImage" />
                            </x-filament::input.wrapper>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                                {{ \App\Support\RivoLang::label('Lokaler Loopback-Port (127.0.0.1)', 'Local Loopback Port (127.0.0.1)') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="number" min="1024" max="65535" wire:model="localPort" />
                            </x-filament::input.wrapper>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                                {{ \App\Support\RivoLang::label('CrowdSec LAPI URL', 'CrowdSec LAPI URL') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="text" wire:model="lapiUrl" placeholder="http://host.docker.internal:8085" />
                            </x-filament::input.wrapper>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                                {{ \App\Support\RivoLang::label('Base-Path (optional, z. B. /crowdsec-ui)', 'Base Path (optional, e.g. /crowdsec-ui)') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="text" wire:model="basePath" placeholder="/crowdsec-ui" />
                            </x-filament::input.wrapper>
                        </div>
                    @endif
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1.5rem; margin-top: 1rem;">
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                        <x-filament::input.checkbox wire:model="enabled" />
                        <span>{{ \App\Support\RivoLang::label('Integration aktivieren', 'Enable integration') }}</span>
                    </label>
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                        <x-filament::input.checkbox wire:model="embedInPanel" />
                        <span>{{ \App\Support\RivoLang::label('Direkt im RivoCP-Panel einbetten (Iframe)', 'Embed directly in RivoCP panel (iframe)') }}</span>
                    </label>
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 1.25rem;">
                    <x-filament::button type="button" wire:click="saveSettings" icon="heroicon-o-check">
                        {{ \App\Support\RivoLang::label('Speichern', 'Save') }}
                    </x-filament::button>

                    @if ($deploymentMode === 'local_docker')
                        <x-filament::button type="button" color="success" wire:click="deployLocalContainer" icon="heroicon-o-rocket-launch">
                            {{ \App\Support\RivoLang::label('Container deployen / aktualisieren', 'Deploy / Update Container') }}
                        </x-filament::button>
                        <x-filament::button type="button" color="danger" wire:click="uninstallLocalContainer" icon="heroicon-o-trash">
                            {{ \App\Support\RivoLang::label('Container entfernen', 'Remove Container') }}
                        </x-filament::button>
                    @else
                        <x-filament::button type="button" color="info" wire:click="enrollNode" icon="heroicon-o-link">
                            {{ \App\Support\RivoLang::label('Server per Fleet-Agent anmelden', 'Enroll Server via Fleet Agent') }}
                        </x-filament::button>
                    @endif
                </div>
            </x-filament::section>
        </div>
    @endif

    @if ($isConfigured && $embedInPanel && $baseUrl !== '')
        <div style="overflow: hidden; border-radius: 0.75rem; border: 1px solid var(--rivo-border, #e4e4e7); background: var(--rivo-surface, #ffffff);">
            <iframe
                src="{{ $baseUrl }}"
                title="CrowdSec Web UI"
                style="width: 100%; height: 78vh; border: 0; display: block;"
                sandbox="allow-same-origin allow-scripts allow-forms allow-popups allow-downloads"
                referrerpolicy="no-referrer"
            ></iframe>
        </div>
    @elseif ($isConfigured && ! $embedInPanel)
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('CrowdSec Web UI bereit', 'CrowdSec Web UI Ready') }}</x-slot>
            <p style="font-size: 0.875rem; margin-bottom: 1rem;">
                {{ \App\Support\RivoLang::label(
                    'Die Einbettung im Panel ist deaktiviert. Öffne das Dashboard über den Button oben rechts in einem neuen Tab.',
                    'Panel embedding is disabled. Open the dashboard in a new tab using the button in the top right.'
                ) }}
            </p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
