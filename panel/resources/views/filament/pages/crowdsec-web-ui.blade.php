<x-filament-panels::page>
    {{-- TOP TOOLBAR: Multi-Instance Selector + Period Switcher + Live Status --}}
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1rem;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
            <div style="min-width: 220px;">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="selectedInstance">
                        <option value="all">{{ \App\Support\RivoLang::label('Alle Instanzen', 'All Instances') }} ({{ count($instances) }})</option>
                        @foreach ($instances as $inst)
                            <option value="{{ $inst['id'] }}">
                                {{ ($inst['type'] === 'external' ? '[Extern] ' : '[RivoCP] ') . $inst['name'] }}
                            </option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <x-filament::badge :color="$lapiConnected ? 'success' : 'warning'">
                {{ $lapiStatusText }}
            </x-filament::badge>
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem;">
            @foreach (['24h', '7d', '30d'] as $p)
                <x-filament::button
                    type="button"
                    size="sm"
                    :color="$period === $p ? 'primary' : 'gray'"
                    wire:click="setPeriod('{{ $p }}')"
                >{{ $p }}</x-filament::button>
            @endforeach
            <x-filament::button type="button" size="sm" color="gray" wire:click="refreshLiveData" icon="heroicon-o-arrow-path">
                {{ \App\Support\RivoLang::label('Aktualisieren', 'Refresh') }}
            </x-filament::button>
        </div>
    </div>

    {{-- 8-TAB NAVIGATION (1:1 CrowdSec Web UI Parity) --}}
    <div style="margin-bottom: 1.25rem; overflow-x: auto;">
        <x-filament::tabs>
            <x-filament::tabs.item :active="$workspaceTab === 'overview'" wire:click="setTab('overview')" icon="heroicon-o-squares-2x2">
                {{ \App\Support\RivoLang::label('Dashboard', 'Dashboard') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'alerts'" wire:click="setTab('alerts')" icon="heroicon-o-bell-alert">
                {{ \App\Support\RivoLang::label('Alerts', 'Alerts') }} ({{ $alertCount }})
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'decisions'" wire:click="setTab('decisions')" icon="heroicon-o-no-symbol">
                {{ \App\Support\RivoLang::label('Sperren', 'Decisions') }} ({{ number_format($activeDecisionCount) }})
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'statistics'" wire:click="setTab('statistics')" icon="heroicon-o-chart-bar-square">
                {{ \App\Support\RivoLang::label('Statistiken', 'Statistics') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'inspector'" wire:click="setTab('inspector')" icon="heroicon-o-magnifying-glass-circle">
                {{ \App\Support\RivoLang::label('IP-Inspector', 'IP Inspector') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'allowlists'" wire:click="setTab('allowlists')" icon="heroicon-o-check-badge">
                {{ \App\Support\RivoLang::label('Allowlists', 'Allowlists') }} ({{ $allowlistCount }})
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'marketplace'" wire:click="setTab('marketplace')" icon="heroicon-o-shopping-bag">
                {{ \App\Support\RivoLang::label('Marketplace & Audit', 'Marketplace & Audit') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'metrics'" wire:click="setTab('metrics')" icon="heroicon-o-cpu-chip">
                {{ \App\Support\RivoLang::label('Metriken', 'Metrics') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'nodes'" wire:click="setTab('nodes')" icon="heroicon-o-server-stack">
                {{ \App\Support\RivoLang::label('Nodes & Fleet', 'Nodes & Fleet') }} ({{ $nodeCount }})
            </x-filament::tabs.item>
        </x-filament::tabs>
    </div>

    {{-- ======================== TAB 1: DASHBOARD ======================== --}}
    @if ($workspaceTab === 'overview')
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.85rem; margin-bottom: 1rem;">
            <div style="padding: 0.85rem 1.1rem; border-radius: 0.625rem; background: var(--rivo-surface, #ffffff); border: 1px solid var(--rivo-border, #e4e4e7);">
                <div style="font-size: 0.72rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.65;">{{ \App\Support\RivoLang::label('Aktive Sperren', 'Active Decisions') }}</div>
                <div style="font-size: 1.5rem; font-weight: 600; line-height: 1.25; margin-top: 0.2rem; font-variant-numeric: tabular-nums;">{{ number_format($activeDecisionCount) }}</div>
            </div>
            <div style="padding: 0.85rem 1.1rem; border-radius: 0.625rem; background: var(--rivo-surface, #ffffff); border: 1px solid var(--rivo-border, #e4e4e7);">
                <div style="font-size: 0.72rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.65;">{{ \App\Support\RivoLang::label("Alerts ({$period})", "Alerts ({$period})") }}</div>
                <div style="font-size: 1.5rem; font-weight: 600; line-height: 1.25; margin-top: 0.2rem; font-variant-numeric: tabular-nums;">{{ number_format($alertCount) }}</div>
            </div>
            <div style="padding: 0.85rem 1.1rem; border-radius: 0.625rem; background: var(--rivo-surface, #ffffff); border: 1px solid var(--rivo-border, #e4e4e7);">
                <div style="font-size: 0.72rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.65;">{{ \App\Support\RivoLang::label('Eindeutige Angreifer-IPs', 'Unique Attacking IPs') }}</div>
                <div style="font-size: 1.5rem; font-weight: 600; line-height: 1.25; margin-top: 0.2rem; font-variant-numeric: tabular-nums;">{{ number_format($uniqueIpCount) }}</div>
            </div>
            <div style="padding: 0.85rem 1.1rem; border-radius: 0.625rem; background: var(--rivo-surface, #ffffff); border: 1px solid var(--rivo-border, #e4e4e7);">
                <div style="font-size: 0.72rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.65;">{{ \App\Support\RivoLang::label('Wiederholungstäter', 'Repeat Offenders') }}</div>
                <div style="font-size: 1.5rem; font-weight: 600; line-height: 1.25; margin-top: 0.2rem; font-variant-numeric: tabular-nums; color: #d97706;">{{ number_format($repeatOffenderCount) }}</div>
            </div>
        </div>

        {{-- Real Natural Earth World Attack Map (178 Countries Choropleth + Attack Dots) + Slim Timeline --}}
        <style>
            @keyframes csMapPulse {
                0% { r: 3.5; opacity: 0.9; }
                100% { r: 14; opacity: 0; }
            }
            .cs-map-pulse { animation: csMapPulse 2.2s cubic-bezier(0.2, 0.7, 0.3, 1) infinite; }
            .cs-map-wrap {
                background: #ffffff;
                border: 1px solid var(--rivo-border, #e4e4e7);
            }
            .dark .cs-map-wrap {
                background: linear-gradient(180deg, #0b1220 0%, #070b14 100%);
                border-color: rgba(148, 163, 184, 0.18);
            }
            .cs-map-grid { stroke: rgba(15, 23, 42, 0.06); }
            .dark .cs-map-grid { stroke: rgba(148, 163, 184, 0.08); }
            .cs-map-countries { stroke: #cbd5e1; }
            .dark .cs-map-countries { stroke: rgba(148, 163, 184, 0.28); }
            .cs-country { transition: fill 150ms ease, opacity 150ms ease; }
            .cs-country--empty { fill: #e4e4e7; }
            .dark .cs-country--empty { fill: rgba(148, 163, 184, 0.20); }
            .cs-country:hover { opacity: 0.85; stroke: #09090b; stroke-width: 0.85; }
            .dark .cs-country:hover { stroke: #ffffff; }
        </style>
        @php
            static $worldCountries = null;
            if ($worldCountries === null) {
                $mapPath = resource_path('data/world-map-countries.json');
                $worldCountries = is_readable($mapPath) ? (json_decode((string) file_get_contents($mapPath), true) ?: []) : [];
            }
            $heatScale = ['#ffa59c', '#ff8a81', '#ff6b63', '#f94a4b', '#e32934', '#bd1026'];
            $maxCountryHits = max(1, !empty($topCountries) ? max($topCountries) : 1);
            $maxGeo = max(1, (int) collect($attackPoints)->max('count'));
        @endphp
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Weltkarte — Live-Angriffspunkte', 'World Map — Live Attack Origins') }} ({{ count($attackPoints) }})</x-slot>
                <div class="cs-map-wrap" style="position: relative; width: 100%; aspect-ratio: 1000 / 415; border-radius: 0.625rem; overflow: hidden;">
                    <svg viewBox="0 25 1000 415" style="width: 100%; height: 100%; display: block;" role="img" aria-label="CrowdSec World Attack Map">
                        {{-- Subtle graticule --}}
                        <g class="cs-map-grid" stroke-width="0.7">
                            <line x1="0" y1="125" x2="1000" y2="125"/><line x1="0" y1="250" x2="1000" y2="250"/><line x1="0" y1="375" x2="1000" y2="375"/>
                            <line x1="200" y1="0" x2="200" y2="500"/><line x1="400" y1="0" x2="400" y2="500"/><line x1="600" y1="0" x2="600" y2="500"/><line x1="800" y1="0" x2="800" y2="500"/>
                        </g>
                        {{-- Real Natural Earth 50m countries with choropleth heat coloring --}}
                        <g class="cs-map-countries" stroke-width="0.55" stroke-linejoin="round">
                            @foreach ($worldCountries as $c)
                                @php
                                    $iso = $c['iso'] ?? '';
                                    $hits = (int) ($topCountries[$iso] ?? 0);
                                    $fill = null;
                                    if ($hits > 0) {
                                        $idx = min(5, (int) floor(($hits / $maxCountryHits) * 5.99));
                                        $fill = $heatScale[$idx];
                                    }
                                @endphp
                                <path class="cs-country {{ $fill === null ? 'cs-country--empty' : '' }}" d="{{ $c['d'] }}" @if ($fill !== null) fill="{{ $fill }}" @endif>
                                    <title>{{ $c['name'] }} ({{ $iso }}){{ $hits > 0 ? ': ' . number_format($hits) . ' hits' : '' }}</title>
                                </path>
                            @endforeach
                        </g>
                        {{-- Pulsing Attack Origin Markers --}}
                        @foreach ($attackPoints as $pt)
                            @php
                                $radius = min(7.5, max(3.0, 3.0 + (($pt['count'] / $maxGeo) * 4.5)));
                                $color = $pt['count'] >= 5 ? '#e00018' : ($pt['count'] >= 2 ? '#f59e0b' : '#10b981');
                            @endphp
                            <g>
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="{{ $radius }}" fill="none" stroke="{{ $color }}" stroke-width="1.4" class="cs-map-pulse"/>
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="{{ $radius }}" fill="{{ $color }}" fill-opacity="0.92" stroke="#ffffff" stroke-width="0.8">
                                    <title>{{ $pt['cn'] }} · {{ $pt['ip'] }} · {{ $pt['count'] }}× ({{ $pt['scenario'] }})</title>
                                </circle>
                            </g>
                        @endforeach
                    </svg>
                    @if (empty($attackPoints))
                        <div style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 0.8125rem; pointer-events: none;">
                            {{ \App\Support\RivoLang::label('Noch keine Geo-Koordinaten im gewählten Zeitraum.', 'No geo coordinates in selected period yet.') }}
                        </div>
                    @endif
                </div>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label("Alert-Aktivität ({$period})", "Alert Activity Timeline ({$period})") }}</x-slot>
                @php $maxT = max(1, (int) collect($timeline)->max('count')); @endphp
                <div style="position: relative; height: 180px; display: flex; align-items: flex-end; justify-content: space-between; gap: 0.35rem; padding: 1.25rem 0.5rem 0.25rem; background-image: repeating-linear-gradient(to top, rgba(148,163,184,0.14) 0px, rgba(148,163,184,0.14) 1px, transparent 1px, transparent 36px);">
                    @foreach ($timeline as $slot)
                        @php $pct = $slot['count'] > 0 ? max(6, (int) round(($slot['count'] / $maxT) * 100)) : 2; @endphp
                        <div style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 0.3rem; height: 100%; justify-content: flex-end;" title="{{ $slot['label'] }}: {{ $slot['count'] }} alerts">
                            <span style="font-size: 0.68rem; font-weight: 600; opacity: 0.75; font-variant-numeric: tabular-nums; min-height: 0.9rem;">{{ $slot['count'] > 0 ? $slot['count'] : '' }}</span>
                            <div style="width: 14px; max-width: 18px; height: {{ $pct }}%; border-radius: 5px 5px 2px 2px; background: {{ $slot['count'] > 0 ? 'linear-gradient(180deg, #10b981, #059669)' : 'rgba(148,163,184,0.20)' }}; transition: height 200ms ease;"></div>
                            <span style="font-size: 0.66rem; opacity: 0.65; white-space: nowrap;">{{ $slot['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Top Angriffs-Szenarien', 'Top Attack Scenarios') }}</x-slot>
                @if (empty($topScenarios))
                    <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Keine aktiven Szenarien.', 'No active scenarios.') }}</p>
                @else
                    @php $maxSc = max($topScenarios); @endphp
                    <div style="display: flex; flex-direction: column; gap: 0.55rem;">
                        @foreach ($topScenarios as $scenario => $count)
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.8125rem; margin-bottom: 0.2rem;">
                                    <span style="font-family: monospace;">{{ $scenario }}</span>
                                    <strong style="font-variant-numeric: tabular-nums;">{{ number_format($count) }}</strong>
                                </div>
                                <div style="height: 6px; border-radius: 999px; background: rgba(148,163,184,0.2); overflow: hidden;">
                                    <div style="height: 100%; width: {{ max(4, round(($count / max(1, $maxSc)) * 100)) }}%; background: #10b981;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Herkunftsländer & Origins', 'Top Countries & Origins') }}</x-slot>
                <div style="display: flex; flex-wrap: wrap; gap: 0.4rem; margin-bottom: 0.85rem;">
                    @foreach ($origins as $orig => $cnt)
                        <x-filament::badge :color="$orig === 'CAPI' ? 'info' : ($orig === 'rivocp' ? 'warning' : 'success')">
                            {{ $orig }}: {{ number_format($cnt) }}
                        </x-filament::badge>
                    @endforeach
                </div>
                @if (empty($topCountries))
                    <p style="font-size: 0.8125rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Noch keine Geo-Daten in aktuellen Alerts.', 'No geo data in recent alerts yet.') }}</p>
                @else
                    @php $maxCn = max($topCountries); @endphp
                    <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                        @foreach ($topCountries as $cn => $count)
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.8125rem; margin-bottom: 0.15rem;">
                                    <span style="font-weight: 600;">{{ $cn }}</span>
                                    <strong style="font-variant-numeric: tabular-nums;">{{ number_format($count) }}</strong>
                                </div>
                                <div style="height: 5px; border-radius: 999px; background: rgba(148,163,184,0.2); overflow: hidden;">
                                    <div style="height: 100%; width: {{ max(6, round(($count / max(1, $maxCn)) * 100)) }}%; background: #0ea5e9;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        </div>

        {{-- Quick Manual Ban Card --}}
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('Schnellsperre (Direkt auf LAPI + DB)', 'Quick Manual Ban (Live LAPI + DB)') }}</x-slot>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem;">
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">{{ \App\Support\RivoLang::label('Bereich', 'Scope') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="banScope">
                            <option value="Ip">IP</option>
                            <option value="Range">CIDR Range</option>
                            <option value="Country">Country</option>
                            <option value="AS">ASN</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">{{ \App\Support\RivoLang::label('Zielwert', 'Target Value') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="banValue" placeholder="198.51.100.42" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">{{ \App\Support\RivoLang::label('Aktion', 'Action') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="banType">
                            <option value="ban">Ban</option>
                            <option value="captcha">Captcha</option>
                            <option value="throttle">Throttle</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">{{ \App\Support\RivoLang::label('Dauer', 'Duration') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="banDuration">
                            <option value="4h">4h</option>
                            <option value="24h">24h</option>
                            <option value="7d">7d</option>
                            <option value="30d">30d</option>
                            <option value="3650d">Permanent (3650d)</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">{{ \App\Support\RivoLang::label('Grund', 'Reason') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="banReason" placeholder="manual/rivocp" />
                    </x-filament::input.wrapper>
                </div>
            </div>
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; margin-top: 0.9rem;">
                <x-filament::button type="button" color="danger" wire:click="addManualBan" icon="heroicon-o-no-symbol">
                    {{ \App\Support\RivoLang::label('Sperre sofort anlegen', 'Add Ban Now') }}
                </x-filament::button>
                <label style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.8125rem; cursor: pointer;">
                    <x-filament::input.checkbox wire:model="banAllInstances" />
                    <span>{{ \App\Support\RivoLang::label('Cluster-weit auf allen Instanzen ausrollen', 'Push across all cluster instances') }}</span>
                </label>
            </div>
        </x-filament::section>
    @endif

    {{-- ======================== TAB 2: ALERTS ======================== --}}
    @if ($workspaceTab === 'alerts')
        @if ($selectedAlertDetail !== null)
            <div style="margin-bottom: 1.25rem;">
                <x-filament::section>
                    <x-slot name="heading">
                        Alert #{{ $selectedAlertDetail['id'] }} — {{ $selectedAlertDetail['scenario'] }}
                    </x-slot>
                    <x-slot name="headerEnd">
                        <x-filament::button type="button" size="xs" color="gray" wire:click="closeAlertDetail">
                            {{ \App\Support\RivoLang::label('Schließen', 'Close') }}
                        </x-filament::button>
                    </x-slot>

                    @php $srcIp = (string) ($selectedAlertDetail['source']['ip'] ?? ''); @endphp
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; margin-bottom: 1rem; font-size: 0.8125rem;">
                        <div><strong>IP:</strong> <code style="font-family: monospace;">{{ $srcIp ?: '—' }}</code></div>
                        <div><strong>Country / AS:</strong> {{ ($selectedAlertDetail['source']['cn'] ?? '—') . (!empty($selectedAlertDetail['source']['as_name']) ? ' · ' . $selectedAlertDetail['source']['as_name'] : '') }}</div>
                        <div><strong>Events:</strong> {{ $selectedAlertDetail['events_count'] }}</div>
                        <div><strong>Machine:</strong> <code style="font-family: monospace;">{{ $selectedAlertDetail['machine_id'] ?: '—' }}</code></div>
                    </div>

                    @if ($srcIp !== '')
                        <div style="display: flex; flex-wrap: wrap; gap: 0.4rem; margin-bottom: 1rem;">
                            <x-filament::button type="button" size="xs" color="danger" wire:click="addManualBan('{{ $srcIp }}', '3650d')">Permanent Ban (3650d)</x-filament::button>
                            <x-filament::button type="button" size="xs" color="gray" wire:click="runIpInspect('{{ $srcIp }}')">IP Inspector</x-filament::button>
                            @if ($abuseIpdbConfigured)
                                <x-filament::button type="button" size="xs" color="warning" wire:click="reportToAbuseIpdb('{{ $srcIp }}', '{{ $selectedAlertDetail['scenario'] }}')" icon="heroicon-o-flag">{{ \App\Support\RivoLang::label('An AbuseIPDB melden', 'Report to AbuseIPDB') }}</x-filament::button>
                            @endif
                            <x-filament::button tag="a" size="xs" color="gray" href="https://www.abuseipdb.com/check/{{ urlencode($srcIp) }}" target="_blank" rel="noopener noreferrer">AbuseIPDB</x-filament::button>
                            <x-filament::button tag="a" size="xs" color="gray" href="https://www.shodan.io/host/{{ urlencode($srcIp) }}" target="_blank" rel="noopener noreferrer">Shodan</x-filament::button>
                            <x-filament::button tag="a" size="xs" color="gray" href="https://www.virustotal.com/gui/ip-address/{{ urlencode($srcIp) }}" target="_blank" rel="noopener noreferrer">VirusTotal</x-filament::button>
                            <x-filament::button tag="a" size="xs" color="gray" href="https://viz.greynoise.io/ip/{{ urlencode($srcIp) }}" target="_blank" rel="noopener noreferrer">GreyNoise</x-filament::button>
                        </div>
                    @endif

                    @if (!empty($selectedAlertDetail['events']))
                        <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.7; margin-bottom: 0.4rem;">Event Context (Meta)</div>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem; max-height: 260px; overflow-y: auto;">
                            @foreach ($selectedAlertDetail['events'] as $ev)
                                <div style="padding: 0.55rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.22); font-size: 0.78rem;">
                                    <div style="opacity: 0.7; margin-bottom: 0.25rem;">{{ $ev['timestamp'] ?? '' }}</div>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                        @foreach (($ev['meta'] ?? []) as $meta)
                                            <span style="padding: 0.15rem 0.45rem; border-radius: 4px; background: rgba(148,163,184,0.14); font-family: monospace;">
                                                <strong>{{ $meta['key'] ?? '' }}:</strong> {{ $meta['value'] ?? '' }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>
        @endif

        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('CrowdSec Live-Alerts', 'CrowdSec Live Alerts') }}</x-slot>
            <x-slot name="headerEnd">
                <x-filament::button type="button" size="xs" color="gray" wire:click="exportAlertsJson" icon="heroicon-o-arrow-down-tray">JSON Export</x-filament::button>
            </x-slot>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
                <div style="flex: 1; min-width: 220px; max-width: 360px;">
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model.live="alertSearch" :placeholder="\App\Support\RivoLang::label('Nach IP, Szenario, Land oder Instanz filtern…', 'Filter by IP, scenario, country, or instance…')" />
                    </x-filament::input.wrapper>
                </div>
                <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8125rem; cursor: pointer;">
                    <x-filament::input.checkbox wire:model.live="alertOnlyLocal" />
                    <span>{{ \App\Support\RivoLang::label('Ohne CAPI', 'Exclude CAPI') }}</span>
                </label>
                <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8125rem; cursor: pointer;">
                    <x-filament::input.checkbox wire:model.live="alertOnlyActive" />
                    <span>{{ \App\Support\RivoLang::label('Nur mit Sperre', 'Active decision only') }}</span>
                </label>
            </div>

            @php
                $aq = strtolower(trim($alertSearch));
                $filteredAlerts = array_values(array_filter($liveAlerts, function (array $a) use ($aq): bool {
                    if ($this->alertOnlyLocal && in_array(strtolower((string) ($a['origin'] ?? '')), ['capi', 'lists'], true)) return false;
                    if ($this->alertOnlyActive && empty($a['has_decision'])) return false;
                    if ($aq === '') return true;
                    $hay = strtolower(($a['scenario'] ?? '') . ' ' . ($a['source']['ip'] ?? '') . ' ' . ($a['source']['cn'] ?? '') . ' ' . ($a['source']['as_name'] ?? '') . ' ' . ($a['instance'] ?? ''));
                    return str_contains($hay, $aq);
                }));
                $aPerPage = 25;
                $aTotalPages = max(1, (int) ceil(count($filteredAlerts) / $aPerPage));
                $aCurPage = max(1, min($alertPage, $aTotalPages));
                $pagedAlerts = array_slice($filteredAlerts, ($aCurPage - 1) * $aPerPage, $aPerPage);
            @endphp

            @if (empty($pagedAlerts))
                <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Keine Alerts für die aktuellen Filter gefunden.', 'No alerts match the current filters.') }}</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;">
                                <th style="padding: 0.5rem;">IP / Source</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Szenario', 'Scenario') }}</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Land / ASN', 'Country / ASN') }}</th>
                                <th style="padding: 0.5rem;">Instanz</th>
                                <th style="padding: 0.5rem;">Events</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Zeitpunkt', 'Created') }}</th>
                                <th style="padding: 0.5rem; text-align: right;">{{ \App\Support\RivoLang::label('Aktionen', 'Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pagedAlerts as $alert)
                                @php $ip = (string) ($alert['source']['ip'] ?? ''); @endphp
                                <tr style="border-bottom: 1px solid rgba(148,163,184,0.14);">
                                    <td style="padding: 0.5rem; font-family: monospace; font-weight: 600;">{{ $ip ?: '—' }}</td>
                                    <td style="padding: 0.5rem; font-family: monospace;">{{ $alert['scenario'] ?? '—' }}</td>
                                    <td style="padding: 0.5rem;">{{ ($alert['source']['cn'] ?? '—') . (!empty($alert['source']['as_name']) ? ' · ' . $alert['source']['as_name'] : '') }}</td>
                                    <td style="padding: 0.5rem;"><x-filament::badge color="gray">{{ $alert['instance'] ?? 'local' }}</x-filament::badge></td>
                                    <td style="padding: 0.5rem; font-variant-numeric: tabular-nums;">{{ $alert['events_count'] ?? 1 }}</td>
                                    <td style="padding: 0.5rem; opacity: 0.75;">{{ substr((string) ($alert['created_at'] ?? ''), 0, 19) }}</td>
                                    <td style="padding: 0.5rem; text-align: right; white-space: nowrap;">
                                        @if (!empty($alert['id']))
                                            <x-filament::button type="button" size="xs" color="gray" wire:click="openAlertDetail({{ (int) $alert['id'] }}, '{{ $alert['instance_id'] ?? '' }}')">Details</x-filament::button>
                                        @endif
                                        @if ($ip !== '')
                                            <x-filament::button type="button" size="xs" color="gray" wire:click="runIpInspect('{{ $ip }}')">Inspect</x-filament::button>
                                            @if (!empty($bannedIps[$ip]) || !empty($alert['has_decision']))
                                                <x-filament::button type="button" size="xs" color="gray" disabled icon="heroicon-o-check-circle">{{ \App\Support\RivoLang::label('Gesperrt', 'Banned') }}</x-filament::button>
                                            @else
                                                <x-filament::button type="button" size="xs" color="danger" wire:click="addManualBan('{{ $ip }}')">Ban</x-filament::button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($aTotalPages > 1)
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.85rem; font-size: 0.8125rem;">
                        <span>{{ \App\Support\RivoLang::label("Seite {$aCurPage} von {$aTotalPages}", "Page {$aCurPage} of {$aTotalPages}") }}</span>
                        <div style="display: flex; gap: 0.4rem;">
                            <x-filament::button type="button" size="xs" color="gray" :disabled="$aCurPage <= 1" wire:click="$set('alertPage', {{ max(1, $aCurPage - 1) }})">←</x-filament::button>
                            <x-filament::button type="button" size="xs" color="gray" :disabled="$aCurPage >= $aTotalPages" wire:click="$set('alertPage', {{ min($aTotalPages, $aCurPage + 1) }})">→</x-filament::button>
                        </div>
                    </div>
                @endif
            @endif
        </x-filament::section>
    @endif

    {{-- ======================== TAB 3: DECISIONS ======================== --}}
    @if ($workspaceTab === 'decisions')
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('Aktive Sperren & Entscheidungen', 'Active Bans & Decisions') }} ({{ number_format($activeDecisionCount) }})</x-slot>
            <x-slot name="headerEnd">
                <x-filament::button type="button" size="xs" color="gray" wire:click="exportDecisionsCsv" icon="heroicon-o-arrow-down-tray">CSV Export</x-filament::button>
            </x-slot>

            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                <div style="flex: 1; min-width: 220px; max-width: 340px;">
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model.live="decisionSearch" :placeholder="\App\Support\RivoLang::label('Nach IP, Szenario oder Origin filtern…', 'Filter by IP, scenario, or origin…')" />
                    </x-filament::input.wrapper>
                </div>
                <div style="width: 160px;">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="decisionOriginFilter">
                            <option value="">{{ \App\Support\RivoLang::label('Alle Origins', 'All Origins') }}</option>
                            <option value="crowdsec">crowdsec</option>
                            <option value="rivocp">rivocp</option>
                            <option value="CAPI">CAPI</option>
                            <option value="lists">lists</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div style="width: 150px;">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="decisionTypeFilter">
                            <option value="">{{ \App\Support\RivoLang::label('Alle Typen', 'All Types') }}</option>
                            <option value="ban">ban</option>
                            <option value="captcha">captcha</option>
                            <option value="throttle">throttle</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            </div>

            @php
                $dq = strtolower(trim($decisionSearch));
                $filteredDecisions = array_values(array_filter($liveDecisions, function (array $d) use ($dq): bool {
                    if ($this->decisionOriginFilter !== '' && strcasecmp((string) ($d['origin'] ?? ''), $this->decisionOriginFilter) !== 0) return false;
                    if ($this->decisionTypeFilter !== '' && strcasecmp((string) ($d['type'] ?? ''), $this->decisionTypeFilter) !== 0) return false;
                    if ($dq === '') return true;
                    $hay = strtolower(($d['value'] ?? '') . ' ' . ($d['scenario'] ?? '') . ' ' . ($d['origin'] ?? '') . ' ' . ($d['instance'] ?? ''));
                    return str_contains($hay, $dq);
                }));
                $dPerPage = 25;
                $dTotalPages = max(1, (int) ceil(count($filteredDecisions) / $dPerPage));
                $dCurPage = max(1, min($decisionPage, $dTotalPages));
                $pagedDecisions = array_slice($filteredDecisions, ($dCurPage - 1) * $dPerPage, $dPerPage);
            @endphp

            @if (empty($pagedDecisions))
                <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Keine Sperren für diesen Filter.', 'No decisions match this filter.') }}</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;">
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Ziel', 'Target') }}</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Aktion', 'Action') }}</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Dauer', 'Duration') }}</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Szenario / Grund', 'Scenario / Reason') }}</th>
                                <th style="padding: 0.5rem;">Origin</th>
                                <th style="padding: 0.5rem;">Instanz</th>
                                <th style="padding: 0.5rem; text-align: right;">{{ \App\Support\RivoLang::label('Aktionen', 'Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pagedDecisions as $dec)
                                @php $val = (string) ($dec['value'] ?? ''); @endphp
                                <tr style="border-bottom: 1px solid rgba(148,163,184,0.14);">
                                    <td style="padding: 0.5rem; font-family: monospace; font-weight: 600;">{{ $val }}</td>
                                    <td style="padding: 0.5rem;"><x-filament::badge color="danger">{{ $dec['type'] ?? 'ban' }}</x-filament::badge></td>
                                    <td style="padding: 0.5rem;">{{ $dec['duration'] ?? '—' }}</td>
                                    <td style="padding: 0.5rem; font-family: monospace;">{{ $dec['scenario'] ?? '—' }}</td>
                                    <td style="padding: 0.5rem;">{{ $dec['origin'] ?? 'crowdsec' }}</td>
                                    <td style="padding: 0.5rem;"><x-filament::badge color="gray">{{ $dec['instance'] ?? 'local' }}</x-filament::badge></td>
                                    <td style="padding: 0.5rem; text-align: right; white-space: nowrap;">
                                        @if (filter_var($val, FILTER_VALIDATE_IP))
                                            <x-filament::button type="button" size="xs" color="gray" wire:click="runIpInspect('{{ $val }}')">Inspect</x-filament::button>
                                        @endif
                                        <x-filament::button type="button" size="xs" color="danger" wire:click="unbanValue('{{ $val }}', {{ !empty($dec['db_id']) ? (int) $dec['db_id'] : 'null' }})">{{ \App\Support\RivoLang::label('Entsperren', 'Unban') }}</x-filament::button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($dTotalPages > 1)
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.85rem; font-size: 0.8125rem;">
                        <span>{{ \App\Support\RivoLang::label("Seite {$dCurPage} von {$dTotalPages} (Top 200 von " . number_format($activeDecisionCount) . ")", "Page {$dCurPage} of {$dTotalPages} (Top 200 of " . number_format($activeDecisionCount) . ")") }}</span>
                        <div style="display: flex; gap: 0.4rem;">
                            <x-filament::button type="button" size="xs" color="gray" :disabled="$dCurPage <= 1" wire:click="$set('decisionPage', {{ max(1, $dCurPage - 1) }})">←</x-filament::button>
                            <x-filament::button type="button" size="xs" color="gray" :disabled="$dCurPage >= $dTotalPages" wire:click="$set('decisionPage', {{ min($dTotalPages, $dCurPage + 1) }})">→</x-filament::button>
                        </div>
                    </div>
                @endif
            @endif
        </x-filament::section>
    @endif

    {{-- ======================== TAB 4: STATISTICS ======================== --}}
    @if ($workspaceTab === 'statistics')
        @if (!empty($findings))
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                @foreach ($findings as $f)
                    <x-filament::section>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                            <x-filament::badge :color="$f['severity']">{{ strtoupper($f['severity']) }}</x-filament::badge>
                            <strong style="font-size: 0.875rem;">{{ $f['title'] }}</strong>
                        </div>
                        <p style="font-size: 0.8125rem; opacity: 0.78;">{{ $f['detail'] }}</p>
                    </x-filament::section>
                @endforeach
            </div>
        @endif

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Wiederholungstäter (Repeat Offenders)', 'Repeat Offenders') }}</x-slot>
                @if (empty($repeatOffenders))
                    <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Keine Mehrfach-Angreifer im gewählten Zeitraum.', 'No repeat offenders in the selected period.') }}</p>
                @else
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;">
                                    <th style="padding: 0.45rem;">IP</th>
                                    <th style="padding: 0.45rem;">Hits</th>
                                    <th style="padding: 0.45rem;">Szenario</th>
                                    <th style="padding: 0.45rem; text-align: right;">Aktion</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($repeatOffenders as $ro)
                                    <tr style="border-bottom: 1px solid rgba(148,163,184,0.14);">
                                        <td style="padding: 0.45rem; font-family: monospace; font-weight: 600;">{{ $ro['ip'] }} {{ $ro['cn'] ? '(' . $ro['cn'] . ')' : '' }}</td>
                                        <td style="padding: 0.45rem;"><x-filament::badge color="warning">{{ $ro['count'] }}×</x-filament::badge></td>
                                        <td style="padding: 0.45rem; font-family: monospace;">{{ $ro['scenario'] }}</td>
                                        <td style="padding: 0.45rem; text-align: right; white-space: nowrap;">
                                            <x-filament::button type="button" size="xs" color="gray" wire:click="runIpInspect('{{ $ro['ip'] }}')">Inspect</x-filament::button>
                                            @if (!empty($bannedIps[$ro['ip']]))
                                                <x-filament::button type="button" size="xs" color="gray" disabled icon="heroicon-o-check-circle">{{ \App\Support\RivoLang::label('Gesperrt', 'Banned') }}</x-filament::button>
                                            @else
                                                <x-filament::button type="button" size="xs" color="danger" wire:click="addManualBan('{{ $ro['ip'] }}', '3650d')">3650d</x-filament::button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Top Netzwerke (ASN)', 'Top Networks (ASN)') }}</x-slot>
                @if (empty($topAsns))
                    <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Keine ASN-Daten in aktuellen Alerts.', 'No ASN data in recent alerts.') }}</p>
                @else
                    @php $maxAsn = max($topAsns); @endphp
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        @foreach ($topAsns as $asn => $cnt)
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.8125rem; margin-bottom: 0.15rem;">
                                    <span>{{ $asn }}</span>
                                    <strong>{{ number_format($cnt) }}</strong>
                                </div>
                                <div style="height: 5px; border-radius: 999px; background: rgba(148,163,184,0.2); overflow: hidden;">
                                    <div style="height: 100%; width: {{ max(6, round(($cnt / max(1, $maxAsn)) * 100)) }}%; background: #8b5cf6;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        </div>
    @endif

    {{-- ======================== TAB 5: IP INSPECTOR ======================== --}}
    @if ($workspaceTab === 'inspector')
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('IP-Inspector (Decisions, Alerts, Allowlist, CTI & Threat Intel)', 'IP Inspector (Decisions, Alerts, Allowlist, CTI & Threat Intel)') }}</x-slot>
            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; margin-bottom: 1rem;">
                <div style="flex: 1; min-width: 240px; max-width: 400px;">
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="inspectIp" placeholder="20.80.109.57 / 2001:db8::1" />
                    </x-filament::input.wrapper>
                </div>
                <x-filament::button type="button" wire:click="runIpInspect" icon="heroicon-o-magnifying-glass">
                    {{ \App\Support\RivoLang::label('IP prüfen', 'Inspect IP') }}
                </x-filament::button>
            </div>

            @if ($inspectResult !== null)
                @php $inspIp = $inspectResult['ip']; @endphp
                <div style="display: flex; flex-wrap: wrap; gap: 0.45rem; margin-bottom: 1rem;">
                    <x-filament::button type="button" size="xs" color="danger" wire:click="addManualBan('{{ $inspIp }}', '3650d')">Permanent Ban (3650d)</x-filament::button>
                    <x-filament::button type="button" size="xs" color="success" wire:click="addAllowlist('{{ $inspIp }}')">{{ \App\Support\RivoLang::label('Auf Allowlist setzen', 'Add to Allowlist') }}</x-filament::button>
                    @if ($abuseIpdbConfigured)
                        <x-filament::button type="button" size="xs" color="warning" wire:click="reportToAbuseIpdb('{{ $inspIp }}', '{{ $inspectResult['decisions'][0]['scenario'] ?? 'manual/rivocp' }}')" icon="heroicon-o-flag">{{ \App\Support\RivoLang::label('An AbuseIPDB melden', 'Report to AbuseIPDB') }}</x-filament::button>
                    @endif
                    <x-filament::button tag="a" size="xs" color="gray" href="https://www.abuseipdb.com/check/{{ urlencode($inspIp) }}" target="_blank" rel="noopener noreferrer">AbuseIPDB</x-filament::button>
                    <x-filament::button tag="a" size="xs" color="gray" href="https://www.shodan.io/host/{{ urlencode($inspIp) }}" target="_blank" rel="noopener noreferrer">Shodan</x-filament::button>
                    <x-filament::button tag="a" size="xs" color="gray" href="https://www.virustotal.com/gui/ip-address/{{ urlencode($inspIp) }}" target="_blank" rel="noopener noreferrer">VirusTotal</x-filament::button>
                    <x-filament::button tag="a" size="xs" color="gray" href="https://viz.greynoise.io/ip/{{ urlencode($inspIp) }}" target="_blank" rel="noopener noreferrer">GreyNoise</x-filament::button>
                    <x-filament::button tag="a" size="xs" color="gray" href="https://bgpview.io/ip/{{ urlencode($inspIp) }}" target="_blank" rel="noopener noreferrer">BGPView</x-filament::button>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
                    <x-filament::section>
                        <div style="font-size: 0.75rem; opacity: 0.65;">IP</div>
                        <div style="font-family: monospace; font-weight: 700; font-size: 1.05rem;">{{ $inspIp }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.75rem; opacity: 0.65;">{{ \App\Support\RivoLang::label('Aktive Sperren', 'Active Decisions') }}</div>
                        <div style="font-weight: 700; font-size: 1.05rem;">{{ count($inspectResult['decisions']) }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.75rem; opacity: 0.65;">{{ \App\Support\RivoLang::label('Verknüpfte Alerts', 'Linked Alerts') }}</div>
                        <div style="font-weight: 700; font-size: 1.05rem;">{{ count($inspectResult['alerts']) }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.75rem; opacity: 0.65;">Allowlist</div>
                        <div style="font-weight: 700; font-size: 1.05rem;">
                            {{ empty($inspectResult['allowlists']) ? \App\Support\RivoLang::label('Nein', 'No') : implode(', ', $inspectResult['allowlists']) }}
                        </div>
                    </x-filament::section>
                </div>

                @if (!empty($inspectResult['abuseipdb']))
                    @php
                        $ab = $inspectResult['abuseipdb'];
                        $abScore = (int) ($ab['abuseConfidenceScore'] ?? 0);
                        $abColor = $abScore >= 75 ? 'danger' : ($abScore >= 25 ? 'warning' : 'success');
                    @endphp
                    <div style="margin-bottom: 1rem;">
                        <x-filament::section>
                            <x-slot name="heading">AbuseIPDB API v2 Reputation</x-slot>
                            <x-slot name="headerEnd">
                                <x-filament::badge :color="$abColor">Confidence Score: {{ $abScore }}%</x-filament::badge>
                            </x-slot>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.65rem; font-size: 0.8125rem;">
                                <div><strong>Reports (90d):</strong> {{ number_format((int) ($ab['totalReports'] ?? 0)) }} ({{ number_format((int) ($ab['numDistinctUsers'] ?? 0)) }} users)</div>
                                <div><strong>ISP:</strong> {{ $ab['isp'] ?? '—' }}</div>
                                <div><strong>Usage Type:</strong> {{ $ab['usageType'] ?? '—' }}</div>
                                <div><strong>Domain:</strong> {{ $ab['domain'] ?? '—' }}</div>
                                <div><strong>Country:</strong> {{ $ab['countryCode'] ?? '—' }}</div>
                                <div><strong>Tor Exit:</strong> {{ !empty($ab['isTor']) ? 'Yes' : 'No' }} · <strong>Whitelisted:</strong> {{ !empty($ab['isWhitelisted']) ? 'Yes' : 'No' }}</div>
                            </div>
                        </x-filament::section>
                    </div>
                @endif

                @if (!empty($inspectResult['cti']))
                    <x-filament::section>
                        <x-slot name="heading">CrowdSec CTI v2 Reputation</x-slot>
                        <div style="font-size: 0.875rem;">
                            <strong>Reputation:</strong> {{ $inspectResult['cti']['reputation'] ?? 'unknown' }} ·
                            <strong>AS:</strong> {{ $inspectResult['cti']['as_name'] ?? '—' }} ·
                            <strong>Country:</strong> {{ $inspectResult['cti']['location']['country'] ?? '—' }} ·
                            <strong>Background Noise:</strong> {{ $inspectResult['cti']['background_noise_score'] ?? '—' }}/10
                        </div>
                    </x-filament::section>
                @endif
            @endif
        </x-filament::section>
    @endif

    {{-- ======================== TAB 6: ALLOWLISTS ======================== --}}
    @if ($workspaceTab === 'allowlists')
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('Vertrauenswürdige IPs & CIDR-Allowlists', 'Trusted IPs & CIDR Allowlists') }}</x-slot>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">IP / CIDR</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="allowlistCidr" placeholder="192.0.2.10/32" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">{{ \App\Support\RivoLang::label('Grund / Beschreibung', 'Reason / Description') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="allowlistReason" placeholder="Office / Monitoring" />
                    </x-filament::input.wrapper>
                </div>
                <div style="display: flex; align-items: flex-end;">
                    <x-filament::button type="button" wire:click="addAllowlist" icon="heroicon-o-plus">
                        {{ \App\Support\RivoLang::label('Hinzufügen', 'Add Entry') }}
                    </x-filament::button>
                </div>
            </div>

            @if (empty($allowlistEntries))
                <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Noch keine Allowlist-Einträge angelegt.', 'No allowlist entries yet.') }}</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;">
                                <th style="padding: 0.5rem;">IP / CIDR</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Grund', 'Reason') }}</th>
                                <th style="padding: 0.5rem; text-align: right;">{{ \App\Support\RivoLang::label('Aktion', 'Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($allowlistEntries as $al)
                                <tr style="border-bottom: 1px solid rgba(148,163,184,0.14);">
                                    <td style="padding: 0.5rem; font-family: monospace; font-weight: 600;">{{ $al['cidr'] }}</td>
                                    <td style="padding: 0.5rem;">{{ $al['reason'] ?: '—' }}</td>
                                    <td style="padding: 0.5rem; text-align: right;">
                                        <x-filament::button type="button" size="xs" color="danger" wire:click="removeAllowlist({{ (int) $al['id'] }})">{{ \App\Support\RivoLang::label('Entfernen', 'Remove') }}</x-filament::button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif

    {{-- ======================== TAB 7: MARKETPLACE & SERVER AUDIT ======================== --}}
    @if ($workspaceTab === 'marketplace')
        <div style="margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Server-Audit & CrowdSec Hub Marketplace', 'Server Audit & CrowdSec Hub Marketplace') }}</x-slot>
                <x-slot name="description">{{ \App\Support\RivoLang::label('Prüfe laufende Dienste & Docker-Container auf jedem Node, installiere fehlende Schutz-Collections per 1-Klick und verwalte Collections, Scenarios, Parsers & Postoverflows.', 'Audit running services & Docker containers on any node, install recommended collections in 1 click, and manage Collections, Scenarios, Parsers & Postoverflows.') }}</x-slot>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem; margin-bottom: 1rem;">
                    <div style="min-width: 240px;">
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="marketNodeId">
                                @foreach ($instances as $inst)
                                    <option value="{{ $inst['id'] }}">
                                        {{ ($inst['type'] === 'external' ? '[Agent] ' : '[RivoCP] ') . $inst['name'] }}
                                    </option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                    <x-filament::button type="button" wire:click="runServerAudit" icon="heroicon-o-shield-check">
                        {{ \App\Support\RivoLang::label('Server-Audit starten', 'Run Server Audit') }}
                    </x-filament::button>
                    <x-filament::button type="button" color="gray" wire:click="runHubMaintenance('update')" icon="heroicon-o-arrow-path">
                        Hub Update
                    </x-filament::button>
                    <x-filament::button type="button" color="gray" wire:click="runHubMaintenance('upgrade')" icon="heroicon-o-arrow-up-circle">
                        Hub Upgrade
                    </x-filament::button>
                    <x-filament::button type="button" color="gray" wire:click="runHubMaintenance('reload')" icon="heroicon-o-bolt">
                        CrowdSec Reload
                    </x-filament::button>
                </div>

                @if ($marketError !== '')
                    <div style="padding: 0.75rem 1rem; border-radius: 0.5rem; border: 1px solid rgba(239,68,68,0.4); background: rgba(239,68,68,0.08); color: #b91c1c; font-size: 0.8125rem; margin-bottom: 1rem;">
                        <strong>{{ \App\Support\RivoLang::label('Agent-Verbindungsfehler:', 'Agent Connection Error:') }}</strong>
                        {{ $marketError }}
                    </div>
                @endif

                @if ($auditReport !== null)
                    <div style="padding: 1rem; border-radius: 0.625rem; border: 1px solid rgba(16,185,129,0.32); background: rgba(16,185,129,0.05); margin-bottom: 1.25rem;">
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                            <div style="font-size: 0.9375rem; font-weight: 600;">
                                {{ \App\Support\RivoLang::label('Server-Audit Ergebnis:', 'Server Audit Result:') }} {{ $auditReport['hostname'] }}
                            </div>
                            <div style="display: flex; gap: 0.4rem;">
                                <x-filament::badge color="success">{{ $auditReport['installed_count'] }} {{ \App\Support\RivoLang::label('installiert', 'installed') }}</x-filament::badge>
                                <x-filament::badge :color="$auditReport['missing_count'] > 0 ? 'warning' : 'success'">{{ $auditReport['missing_count'] }} {{ \App\Support\RivoLang::label('empfohlen', 'recommended') }}</x-filament::badge>
                            </div>
                        </div>

                        @if (!empty($auditReport['detected_services']) || !empty($auditReport['detected_docker']))
                            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-bottom: 0.85rem; font-size: 0.72rem;">
                                @foreach (array_slice($auditReport['detected_services'], 0, 15) as $svcName)
                                    <span style="padding: 0.15rem 0.45rem; border-radius: 4px; background: rgba(148,163,184,0.16); font-family: monospace;">{{ $svcName }}</span>
                                @endforeach
                                @foreach (array_slice($auditReport['detected_docker'], 0, 10) as $dkName)
                                    <span style="padding: 0.15rem 0.45rem; border-radius: 4px; background: rgba(14,165,233,0.14); font-family: monospace;">🐳 {{ $dkName }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if (!empty($auditReport['recommendations']))
                            <div style="overflow-x: auto;">
                                <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                                    <thead>
                                        <tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;">
                                            <th style="padding: 0.45rem;">Collection / Paket</th>
                                            <th style="padding: 0.45rem;">{{ \App\Support\RivoLang::label('Erkannt', 'Detected') }}</th>
                                            <th style="padding: 0.45rem;">{{ \App\Support\RivoLang::label('Grund', 'Reason') }}</th>
                                            <th style="padding: 0.45rem;">Severity</th>
                                            <th style="padding: 0.45rem; text-align: right;">Aktion</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($auditReport['recommendations'] as $rec)
                                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.14);">
                                                <td style="padding: 0.45rem; font-family: monospace; font-weight: 600;">{{ $rec['name'] ?? '' }}</td>
                                                <td style="padding: 0.45rem;">{{ $rec['detected'] ?? '—' }}</td>
                                                <td style="padding: 0.45rem; opacity: 0.85;">{{ $rec['reason'] ?? '' }}</td>
                                                <td style="padding: 0.45rem;">
                                                    <x-filament::badge :color="($rec['severity'] ?? '') === 'high' ? 'danger' : (($rec['severity'] ?? '') === 'medium' ? 'warning' : 'info')">
                                                        {{ strtoupper((string) ($rec['severity'] ?? 'info')) }}
                                                    </x-filament::badge>
                                                </td>
                                                <td style="padding: 0.45rem; text-align: right; white-space: nowrap;">
                                                    @if (!empty($rec['installed']))
                                                        <x-filament::button type="button" size="xs" color="gray" disabled icon="heroicon-o-check-circle">{{ \App\Support\RivoLang::label('Installiert', 'Installed') }}</x-filament::button>
                                                    @else
                                                        <x-filament::button type="button" size="xs" color="success" wire:click="installMarketItem('{{ $rec['name'] ?? '' }}', '{{ ($rec['type'] ?? 'collection') === 'collection' ? 'collections' : ($rec['type'] ?? 'collections') }}')" icon="heroicon-o-arrow-down-tray">{{ \App\Support\RivoLang::label('Installieren', 'Install') }}</x-filament::button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Hub Marketplace Browser --}}
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem; margin-bottom: 1rem;">
                    <div style="width: 170px;">
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="marketType">
                                <option value="collections">Collections</option>
                                <option value="scenarios">Scenarios</option>
                                <option value="parsers">Parsers</option>
                                <option value="postoverflows">Postoverflows</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                    <div style="width: 160px;">
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="marketFilter">
                                <option value="all">{{ \App\Support\RivoLang::label('Alle Status', 'All Status') }}</option>
                                <option value="installed">{{ \App\Support\RivoLang::label('Installiert', 'Installed') }}</option>
                                <option value="available">{{ \App\Support\RivoLang::label('Verfügbar', 'Available') }}</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                    <div style="flex: 1; min-width: 220px; max-width: 380px;">
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model.live="marketSearch" :placeholder="\App\Support\RivoLang::label('Hub durchsuchen (z. B. nginx, sshd, wordpress, proxmox)…', 'Search Hub (e.g. nginx, sshd, wordpress, proxmox)…')" />
                        </x-filament::input.wrapper>
                    </div>
                    <x-filament::button type="button" size="sm" color="gray" wire:click="loadMarketplace" icon="heroicon-o-arrow-path">{{ \App\Support\RivoLang::label('Neu laden', 'Reload') }}</x-filament::button>
                </div>

                @php
                    $mq = strtolower(trim($marketSearch));
                    $filteredMarket = array_values(array_filter($marketItems, function (array $it) use ($mq): bool {
                        if ($this->marketFilter === 'installed' && empty($it['installed'])) return false;
                        if ($this->marketFilter === 'available' && !empty($it['installed'])) return false;
                        if ($mq === '') return true;
                        return str_contains(strtolower($it['name'] . ' ' . $it['description']), $mq);
                    }));
                    $mPerPage = 24;
                    $mTotalPages = max(1, (int) ceil(count($filteredMarket) / $mPerPage));
                    $mCurPage = max(1, min($marketPage, $mTotalPages));
                    $pagedMarket = array_slice($filteredMarket, ($mCurPage - 1) * $mPerPage, $mPerPage);
                @endphp

                @if (empty($pagedMarket))
                    <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Keine Hub-Pakete gefunden.', 'No Hub items found.') }}</p>
                @else
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 0.75rem;">
                        @foreach ($pagedMarket as $it)
                            <div style="display: flex; flex-direction: column; justify-content: space-between; gap: 0.5rem; padding: 0.85rem 1rem; border-radius: 0.625rem; border: 1px solid {{ $it['installed'] ? 'rgba(16,185,129,0.40)' : 'var(--rivo-border, #e4e4e7)' }}; background: {{ $it['installed'] ? 'rgba(16,185,129,0.05)' : 'var(--rivo-surface, #ffffff)' }};">
                                <div>
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.4rem;">
                                        <span style="font-family: monospace; font-size: 0.8125rem; font-weight: 600; word-break: break-all;">{{ $it['name'] }}</span>
                                        <x-filament::badge :color="$it['installed'] ? 'success' : 'gray'">{{ $it['installed'] ? \App\Support\RivoLang::label('Aktiv', 'Installed') : ($it['version'] ?: 'Hub') }}</x-filament::badge>
                                    </div>
                                    @if ($it['description'] !== '')
                                        <p style="font-size: 0.75rem; opacity: 0.75; margin-top: 0.35rem; line-height: 1.45;">{{ $it['description'] }}</p>
                                    @endif
                                </div>
                                <div style="display: flex; justify-content: flex-end; gap: 0.4rem; padding-top: 0.4rem; border-top: 1px solid rgba(148,163,184,0.16);">
                                    @if ($it['installed'])
                                        <x-filament::button type="button" size="xs" color="danger" wire:click="removeMarketItem('{{ $it['name'] }}')">{{ \App\Support\RivoLang::label('Entfernen', 'Remove') }}</x-filament::button>
                                    @else
                                        <x-filament::button type="button" size="xs" color="success" wire:click="installMarketItem('{{ $it['name'] }}')" icon="heroicon-o-arrow-down-tray">{{ \App\Support\RivoLang::label('Installieren', 'Install') }}</x-filament::button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($mTotalPages > 1)
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.85rem; font-size: 0.8125rem;">
                            <span>{{ \App\Support\RivoLang::label("Seite {$mCurPage} von {$mTotalPages} (" . count($filteredMarket) . ' Pakete)', "Page {$mCurPage} of {$mTotalPages} (" . count($filteredMarket) . ' items)') }}</span>
                            <div style="display: flex; gap: 0.4rem;">
                                <x-filament::button type="button" size="xs" color="gray" :disabled="$mCurPage <= 1" wire:click="$set('marketPage', {{ max(1, $mCurPage - 1) }})">←</x-filament::button>
                                <x-filament::button type="button" size="xs" color="gray" :disabled="$mCurPage >= $mTotalPages" wire:click="$set('marketPage', {{ min($mTotalPages, $mCurPage + 1) }})">→</x-filament::button>
                            </div>
                        </div>
                    @endif
                @endif
            </x-filament::section>
        </div>
    @endif

    {{-- ======================== TAB 8: PROMETHEUS METRICS ======================== --}}
    @if ($workspaceTab === 'metrics')
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('CrowdSec Runtime-Metriken (Prometheus)', 'CrowdSec Runtime Metrics (Prometheus)') }}</x-slot>
            <x-slot name="headerEnd">
                <x-filament::button type="button" size="xs" color="gray" wire:click="refreshMetrics" icon="heroicon-o-arrow-path">{{ \App\Support\RivoLang::label('Neu laden', 'Reload') }}</x-filament::button>
            </x-slot>

            @if (empty($metricsData['reachable']))
                <p style="font-size: 0.875rem; opacity: 0.75;">
                    {{ \App\Support\RivoLang::label('Prometheus-Endpoint nicht erreichbar:', 'Prometheus endpoint unreachable:') }}
                    <code>{{ $metricsEndpoint }}</code>
                    @if (!empty($metricsData['error'])) ({{ $metricsData['error'] }}) @endif
                </p>
            @else
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem;">
                    <x-filament::section>
                        <div style="font-size: 0.72rem; opacity: 0.65;">PARSED LINES</div>
                        <div style="font-size: 1.5rem; font-weight: 700;">{{ number_format($metricsData['totals']['lines_parsed'] ?? 0) }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.72rem; opacity: 0.65;">UNPARSED LINES</div>
                        <div style="font-size: 1.5rem; font-weight: 700;">{{ number_format($metricsData['totals']['lines_unparsed'] ?? 0) }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.72rem; opacity: 0.65;">BUCKET OVERFLOWS</div>
                        <div style="font-size: 1.5rem; font-weight: 700;">{{ number_format($metricsData['totals']['bucket_overflows'] ?? 0) }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.72rem; opacity: 0.65;">LAPI REQUESTS</div>
                        <div style="font-size: 1.5rem; font-weight: 700;">{{ number_format($metricsData['totals']['lapi_requests'] ?? 0) }}</div>
                    </x-filament::section>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                    <div>
                        <h4 style="font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Parsers</h4>
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.78rem;">
                            <thead><tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;"><th style="padding: 0.4rem;">Parser</th><th style="padding: 0.4rem;">Parsed</th><th style="padding: 0.4rem;">Unparsed</th></tr></thead>
                            <tbody>
                                @foreach (($metricsData['parsers'] ?? []) as $p)
                                    <tr style="border-bottom: 1px solid rgba(148,163,184,0.12);"><td style="padding: 0.4rem; font-family: monospace;">{{ $p['name'] }}</td><td style="padding: 0.4rem;">{{ number_format($p['parsed']) }}</td><td style="padding: 0.4rem;">{{ number_format($p['unparsed']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div>
                        <h4 style="font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Buckets</h4>
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.78rem;">
                            <thead><tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;"><th style="padding: 0.4rem;">Bucket</th><th style="padding: 0.4rem;">Poured</th><th style="padding: 0.4rem;">Overflows</th></tr></thead>
                            <tbody>
                                @foreach (($metricsData['buckets'] ?? []) as $b)
                                    <tr style="border-bottom: 1px solid rgba(148,163,184,0.12);"><td style="padding: 0.4rem; font-family: monospace;">{{ $b['name'] }}</td><td style="padding: 0.4rem;">{{ number_format($b['poured']) }}</td><td style="padding: 0.4rem;">{{ number_format($b['overflowed']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </x-filament::section>
    @endif

    {{-- ======================== TAB 8: NODES, FLEET, COLLECTIONS & SETTINGS ======================== --}}
    @if ($workspaceTab === 'nodes')
        {{-- 0. Automatic Fleet Enrollment (1-Line Installer + Live 5s Pending Approvals) --}}
        <div style="margin-bottom: 1.25rem;" wire:poll.5s="pollPendingEnrollments">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Automatisches Fleet-Enrollment (crowdsec-node-agent)', 'Automatic Fleet Enrollment (crowdsec-node-agent)') }}</x-slot>
                <x-slot name="description">
                    {{ \App\Support\RivoLang::label(
                        'Binde beliebige externe Linux-/Proxmox-/Dokploy-Server per 1-Zeilen-Befehl vollautomatisch an — ohne manuelle LAPI-Passwörter. Neue Server erscheinen innerhalb von 5 Sekunden zur Genehmigung.',
                        'Enroll any external Linux, Proxmox, or Dokploy server automatically with a single command — no manual LAPI credentials needed. Incoming nodes appear within 5 seconds for approval.'
                    ) }}
                </x-slot>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
                    <x-filament::button type="button" wire:click="generateEnrollmentToken" icon="heroicon-o-key">
                        {{ \App\Support\RivoLang::label('Neues Enrollment-Token generieren (15 Min.)', 'Generate Enrollment Token (15 min)') }}
                    </x-filament::button>
                    @if ($generatedEnrollExpiresAt !== '')
                        <x-filament::badge color="warning">
                            {{ \App\Support\RivoLang::label('Gültig bis', 'Valid until') }} {{ $generatedEnrollExpiresAt }}
                        </x-filament::badge>
                    @endif
                </div>

                @if ($generatedInstallCommand !== '')
                    <div
                        style="margin-bottom: 1rem;"
                        x-data="{
                            copied: false,
                            copyCmd() {
                                const text = this.$refs.enrollCmd.innerText.trim();
                                if (navigator.clipboard && navigator.clipboard.writeText) {
                                    navigator.clipboard.writeText(text).then(() => {
                                        this.copied = true;
                                        setTimeout(() => this.copied = false, 2000);
                                    }).catch(() => this.fallbackCopy(text));
                                } else {
                                    this.fallbackCopy(text);
                                }
                            },
                            fallbackCopy(text) {
                                const ta = document.createElement('textarea');
                                ta.value = text;
                                ta.style.position = 'fixed';
                                ta.style.opacity = '0';
                                document.body.appendChild(ta);
                                ta.select();
                                document.execCommand('copy');
                                document.body.removeChild(ta);
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            }
                        }"
                    >
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.35rem;">
                            <label style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.7;">
                                {{ \App\Support\RivoLang::label('1-Zeilen-Befehl auf dem externen Server ausführen:', 'Run this 1-line command on the external server:') }}
                            </label>
                            <x-filament::button type="button" size="xs" color="gray" x-on:click="copyCmd()" icon="heroicon-o-clipboard-document">
                                <span x-show="!copied">{{ \App\Support\RivoLang::label('Befehl kopieren', 'Copy Command') }}</span>
                                <span x-show="copied" x-cloak style="color: #059669; font-weight: 600;">{{ \App\Support\RivoLang::label('Kopiert ✓', 'Copied ✓') }}</span>
                            </x-filament::button>
                        </div>
                        <pre x-ref="enrollCmd" style="padding: 0.75rem 1rem; border-radius: 0.5rem; background: rgba(15, 23, 42, 0.92); color: #6ee7b7; font-size: 0.78rem; overflow-x: auto; white-space: pre-wrap; word-break: break-all; user-select: all;">{{ $generatedInstallCommand }}</pre>
                    </div>
                @endif

                @if (!empty($pendingEnrollments))
                    <div style="padding: 0.85rem 1rem; border-radius: 0.625rem; border: 1px solid rgba(245, 158, 11, 0.45); background: rgba(245, 158, 11, 0.08);">
                        <div style="font-size: 0.875rem; font-weight: 700; margin-bottom: 0.6rem;">
                            {{ \App\Support\RivoLang::label('Ausstehende Enrollment-Anfragen', 'Pending Enrollment Requests') }} ({{ count($pendingEnrollments) }})
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            @foreach ($pendingEnrollments as $pe)
                                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.5rem 0.75rem; border-radius: 0.5rem; background: rgba(255,255,255,0.65); border: 1px solid rgba(148,163,184,0.22);">
                                    <div style="font-size: 0.8125rem;">
                                        <strong>{{ $pe['hostname'] }}</strong>
                                        <span style="opacity: 0.75; font-family: monospace; margin-left: 0.35rem;">{{ $pe['agent_url'] }}</span>
                                        <span style="opacity: 0.65; margin-left: 0.35rem;">({{ $pe['os'] }}/{{ $pe['arch'] }}{{ $pe['crowdsec_version'] ? ' · ' . $pe['crowdsec_version'] : '' }})</span>
                                    </div>
                                    <div style="display: flex; gap: 0.4rem;">
                                        <x-filament::button type="button" size="xs" color="success" wire:click="approveEnrollment('{{ $pe['id'] }}')">{{ \App\Support\RivoLang::label('Genehmigen', 'Approve') }}</x-filament::button>
                                        <x-filament::button type="button" size="xs" color="danger" wire:click="rejectEnrollment('{{ $pe['id'] }}')">{{ \App\Support\RivoLang::label('Ablehnen', 'Reject') }}</x-filament::button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-filament::section>
        </div>

        {{-- 1. Connected RivoCP Multi-Server & External CrowdSec Instances --}}
        <div style="margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Verbundene CrowdSec-Server (RivoCP Multi-Server + Externe Server)', 'Connected CrowdSec Servers (RivoCP Multi-Server + External)') }}</x-slot>
                <x-slot name="description">{{ \App\Support\RivoLang::label('Alle aktiven RivoCP-Multiserver erscheinen automatisch. Zusätzliche externe Server (z. B. Proxmox, Dokploy, Mail-Relay) können hier angebunden werden.', 'All active RivoCP multi-server nodes appear automatically. Add any external CrowdSec host below.') }}</x-slot>

                <div style="overflow-x: auto; margin-bottom: 1.25rem;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;">
                                <th style="padding: 0.5rem;">Server</th>
                                <th style="padding: 0.5rem;">Typ</th>
                                <th style="padding: 0.5rem;">LAPI URL</th>
                                <th style="padding: 0.5rem;">Bouncer</th>
                                <th style="padding: 0.5rem; text-align: right;">Aktion</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($instances as $inst)
                                <tr style="border-bottom: 1px solid rgba(148,163,184,0.14);">
                                    <td style="padding: 0.5rem; font-weight: 600;">{{ $inst['name'] }}</td>
                                    <td style="padding: 0.5rem;">
                                        <x-filament::badge :color="$inst['type'] === 'rivocp' ? 'success' : (!empty($inst['online']) ? 'success' : 'warning')">
                                            {{ $inst['type'] === 'rivocp' ? 'RivoCP Cluster' : (!empty($inst['online']) ? 'Agent Online' : 'Extern') }}
                                        </x-filament::badge>
                                    </td>
                                    <td style="padding: 0.5rem; font-family: monospace;">{{ $inst['lapi_url'] }}</td>
                                    <td style="padding: 0.5rem;">{{ $inst['bouncer_type'] ?? '—' }}</td>
                                    <td style="padding: 0.5rem; text-align: right;">
                                        @if ($inst['type'] === 'external')
                                            <x-filament::button type="button" size="xs" color="danger" wire:click="removeExternalServer('{{ $inst['id'] }}')">{{ \App\Support\RivoLang::label('Entfernen', 'Remove') }}</x-filament::button>
                                        @else
                                            <x-filament::badge color="gray">{{ \App\Support\RivoLang::label('Auto-Sync', 'Auto-Sync') }}</x-filament::badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h4 style="font-size: 0.875rem; font-weight: 600; margin-bottom: 0.6rem;">{{ \App\Support\RivoLang::label('Externen CrowdSec-Server hinzufügen', 'Add External CrowdSec Server') }}</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.75rem;">
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Name</label>
                        <x-filament::input.wrapper><x-filament::input type="text" wire:model="extName" placeholder="proxmox.goover.dev" /></x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">LAPI URL</label>
                        <x-filament::input.wrapper><x-filament::input type="url" wire:model="extLapiUrl" placeholder="http://10.0.0.5:8080" /></x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Watcher Login</label>
                        <x-filament::input.wrapper><x-filament::input type="text" wire:model="extWatcherLogin" placeholder="rivocp-remote" /></x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Watcher Password</label>
                        <x-filament::input.wrapper><x-filament::input type="password" wire:model="extWatcherPassword" autocomplete="new-password" placeholder="••••••••" /></x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Metrics URL (optional)</label>
                        <x-filament::input.wrapper><x-filament::input type="url" wire:model="extMetricsUrl" placeholder="http://10.0.0.5:6060/metrics" /></x-filament::input.wrapper>
                    </div>
                </div>
                <div style="margin-top: 0.85rem;">
                    <x-filament::button type="button" wire:click="addExternalServer" icon="heroicon-o-plus-circle">
                        {{ \App\Support\RivoLang::label('Externen Server verbinden', 'Connect External Server') }}
                    </x-filament::button>
                </div>
            </x-filament::section>
        </div>

        {{-- 2. Hub Collections --}}
        <div style="margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('CrowdSec Hub-Collections', 'CrowdSec Hub Collections') }}</x-slot>
                @livewire('crowd-sec-collections-manager', ['serverId' => $serverId], key('cs-collections-' . $serverId))
            </x-filament::section>
        </div>

        {{-- 3. LAPI, CTI, Prometheus & Fleet Agent / External UI Settings --}}
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('LAPI, CTI, Prometheus & Fleet-Agent Einstellungen', 'LAPI, CTI, Prometheus & Fleet Agent Settings') }}</x-slot>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Lokale LAPI URL</label>
                    <x-filament::input.wrapper><x-filament::input type="text" wire:model="lapiUrl" placeholder="http://127.0.0.1:8085" /></x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Prometheus Metrics URL</label>
                    <x-filament::input.wrapper><x-filament::input type="text" wire:model="metricsEndpoint" placeholder="http://127.0.0.1:6060/metrics" /></x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">CrowdSec CTI v2 API Key (optional)</label>
                    <x-filament::input.wrapper><x-filament::input type="password" wire:model="ctiApiKey" autocomplete="new-password" placeholder="CTI Smoke API Key" /></x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">
                        AbuseIPDB API v2 Key
                        @if ($abuseIpdbConfigured)
                            <x-filament::badge color="success">{{ \App\Support\RivoLang::label('Aktiv', 'Active') }}</x-filament::badge>
                        @endif
                    </label>
                    <x-filament::input.wrapper><x-filament::input type="password" wire:model="abuseIpdbApiKey" autocomplete="new-password" :placeholder="$abuseIpdbConfigured ? '•••••••• (gespeichert)' : 'AbuseIPDB v2 API Key'" /></x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">{{ \App\Support\RivoLang::label('Zentrale Fleet-Hub URL (optional)', 'Central Fleet Hub URL (optional)') }}</label>
                    <x-filament::input.wrapper><x-filament::input type="url" wire:model="baseUrl" placeholder="https://crowdsec.example.com" /></x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Fleet Enrollment Token</label>
                    <x-filament::input.wrapper><x-filament::input type="password" wire:model="enrollmentToken" autocomplete="new-password" placeholder="cswui_enroll_..." /></x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Node-Agent Port (Standard 8097)</label>
                    <x-filament::input.wrapper><x-filament::input type="number" min="1024" max="65535" wire:model="agentPort" /></x-filament::input.wrapper>
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Erlaubte Hub-IP (UFW)</label>
                    <x-filament::input.wrapper><x-filament::input type="text" wire:model="agentAllowedIp" placeholder="135.125.155.72" /></x-filament::input.wrapper>
                </div>
                @if ($dockerAvailable)
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 500; margin-bottom: 0.25rem;">Docker-Image</label>
                        <x-filament::input.wrapper><x-filament::input type="text" wire:model="dockerImage" /></x-filament::input.wrapper>
                    </div>
                @endif
            </div>

            <div style="margin-top: 0.85rem;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; cursor: pointer;">
                    <x-filament::input.checkbox wire:model="abuseIpdbAutoReport" />
                    <span>{{ \App\Support\RivoLang::label('Manuell gesperrte IPs automatisch an AbuseIPDB v2 melden', 'Automatically report manually banned IPs to AbuseIPDB v2') }}</span>
                </label>
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 1.15rem;">
                <x-filament::button type="button" wire:click="saveSettings" icon="heroicon-o-check">{{ \App\Support\RivoLang::label('Speichern', 'Save') }}</x-filament::button>
                @if ($baseUrl !== '')
                    <x-filament::button type="button" color="info" wire:click="enrollNode" icon="heroicon-o-link">{{ \App\Support\RivoLang::label('crowdsec-node-agent installieren & anmelden', 'Install & Enroll crowdsec-node-agent') }}</x-filament::button>
                @endif
                @if ($dockerAvailable)
                    <x-filament::button type="button" color="success" wire:click="deployLocalContainer" icon="heroicon-o-rocket-launch">Docker Deploy</x-filament::button>
                @endif
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
