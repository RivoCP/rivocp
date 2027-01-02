<x-filament-panels::page>
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1rem;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
            <x-filament::badge :color="$lapiConnected ? 'success' : 'warning'">
                {{ $lapiStatusText }}
            </x-filament::badge>
            <x-filament::badge color="gray">
                {{ \App\Support\RivoLang::label('Natives RivoCP-Dashboard (0 MB Extra-RAM)', 'Native RivoCP Dashboard (0 MB Extra RAM)') }}
            </x-filament::badge>
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
            <x-filament::button type="button" color="gray" wire:click="refreshLiveData" icon="heroicon-o-arrow-path">
                {{ \App\Support\RivoLang::label('Aktualisieren', 'Refresh') }}
            </x-filament::button>
            <x-filament::button tag="a" :href="\RivoCP\CrowdSec\Filament\Resources\CrowdSecNodeResource::getUrl()" color="gray" icon="heroicon-o-server-stack">
                {{ \App\Support\RivoLang::label('Nodes & Bouncer', 'Nodes & Bouncers') }} ({{ $nodeCount }})
            </x-filament::button>
        </div>
    </div>

    <div style="margin-bottom: 1.25rem;">
        <x-filament::tabs>
            <x-filament::tabs.item :active="$workspaceTab === 'overview'" wire:click="setTab('overview')" icon="heroicon-o-chart-bar">
                {{ \App\Support\RivoLang::label('Übersicht', 'Overview') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'alerts'" wire:click="setTab('alerts')" icon="heroicon-o-bell-alert">
                {{ \App\Support\RivoLang::label('Live-Alerts', 'Live Alerts') }} ({{ $alertCount }})
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'decisions'" wire:click="setTab('decisions')" icon="heroicon-o-no-symbol">
                {{ \App\Support\RivoLang::label('Aktive Sperren', 'Active Bans') }} ({{ $activeDecisionCount }})
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'inspector'" wire:click="setTab('inspector')" icon="heroicon-o-magnifying-glass-circle">
                {{ \App\Support\RivoLang::label('IP-Inspector', 'IP Inspector') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'allowlists'" wire:click="setTab('allowlists')" icon="heroicon-o-check-badge">
                {{ \App\Support\RivoLang::label('Allowlists', 'Allowlists') }} ({{ $allowlistCount }})
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'collections'" wire:click="setTab('collections')" icon="heroicon-o-squares-2x2">
                {{ \App\Support\RivoLang::label('Hub-Collections', 'Hub Collections') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$workspaceTab === 'external_ui'" wire:click="setTab('external_ui')" icon="heroicon-o-cog-6-tooth">
                {{ \App\Support\RivoLang::label('Einstellungen & Externe UI', 'Settings & External UI') }}
            </x-filament::tabs.item>
        </x-filament::tabs>
    </div>

    {{-- TAB 1: OVERVIEW --}}
    @if ($workspaceTab === 'overview')
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">{{ \App\Support\RivoLang::label('Aktive Sperren', 'Active Decisions') }}</div>
                <div style="font-size: 2rem; font-weight: 700; margin-top: 0.25rem;">{{ $activeDecisionCount }}</div>
            </x-filament::section>
            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">{{ \App\Support\RivoLang::label('Erfasste Alerts', 'Recent Alerts') }}</div>
                <div style="font-size: 2rem; font-weight: 700; margin-top: 0.25rem;">{{ $alertCount }}</div>
            </x-filament::section>
            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">{{ \App\Support\RivoLang::label('Allowlist-Einträge', 'Allowlist Entries') }}</div>
                <div style="font-size: 2rem; font-weight: 700; margin-top: 0.25rem;">{{ $allowlistCount }}</div>
            </x-filament::section>
            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">{{ \App\Support\RivoLang::label('Cluster-Nodes', 'Cluster Nodes') }}</div>
                <div style="font-size: 2rem; font-weight: 700; margin-top: 0.25rem;">{{ $nodeCount }}</div>
            </x-filament::section>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Top Angriffs-Szenarien', 'Top Attack Scenarios') }}</x-slot>
                @if (empty($topScenarios))
                    <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Keine aktiven Szenarien gefunden.', 'No active scenarios found.') }}</p>
                @else
                    <div style="display: flex; flex-direction: column; gap: 0.55rem;">
                        @php $maxSc = max($topScenarios); @endphp
                        @foreach ($topScenarios as $scenario => $count)
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.8125rem; margin-bottom: 0.2rem;">
                                    <span style="font-family: monospace;">{{ $scenario }}</span>
                                    <strong>{{ $count }}</strong>
                                </div>
                                <div style="height: 6px; border-radius: 999px; background: rgba(148,163,184,0.2); overflow: hidden;">
                                    <div style="height: 100%; width: {{ max(6, round(($count / max(1, $maxSc)) * 100)) }}%; background: #10b981;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('Schnellsperre (Manuelle Decision)', 'Quick Manual Ban') }}</x-slot>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.75rem;">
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
                <div style="margin-top: 0.9rem;">
                    <x-filament::button type="button" color="danger" wire:click="addManualBan" icon="heroicon-o-no-symbol">
                        {{ \App\Support\RivoLang::label('Sperre sofort anlegen', 'Add Ban Now') }}
                    </x-filament::button>
                </div>
            </x-filament::section>
        </div>
    @endif

    {{-- TAB 2: LIVE ALERTS --}}
    @if ($workspaceTab === 'alerts')
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('CrowdSec Live-Alerts', 'CrowdSec Live Alerts') }}</x-slot>
            <div style="margin-bottom: 1rem; max-width: 360px;">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.live="alertSearch" :placeholder="\App\Support\RivoLang::label('Nach IP, Szenario oder Land filtern…', 'Filter by IP, scenario, or country…')" />
                </x-filament::input.wrapper>
            </div>
            @php
                $q = strtolower(trim($alertSearch));
                $filteredAlerts = array_values(array_filter($liveAlerts, function (array $a) use ($q): bool {
                    if ($q === '') return true;
                    $hay = strtolower(($a['scenario'] ?? '') . ' ' . ($a['source']['ip'] ?? '') . ' ' . ($a['source']['cn'] ?? '') . ' ' . ($a['source']['as_name'] ?? ''));
                    return str_contains($hay, $q);
                }));
            @endphp
            @if (empty($filteredAlerts))
                <p style="font-size: 0.875rem; opacity: 0.7;">
                    {{ \App\Support\RivoLang::label('Keine Live-Alerts vorhanden. Prüfe ggf. die LAPI-Zugangsdaten unter „LAPI & Externe Web UI“.', 'No live alerts available. Check LAPI credentials under "LAPI & External Web UI" if needed.') }}
                </p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.25); text-align: left;">
                                <th style="padding: 0.5rem;">IP / Source</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Szenario', 'Scenario') }}</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Land / ASN', 'Country / ASN') }}</th>
                                <th style="padding: 0.5rem;">Events</th>
                                <th style="padding: 0.5rem;">{{ \App\Support\RivoLang::label('Zeitpunkt', 'Created') }}</th>
                                <th style="padding: 0.5rem; text-align: right;">{{ \App\Support\RivoLang::label('Aktionen', 'Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($filteredAlerts as $alert)
                                @php $ip = (string) ($alert['source']['ip'] ?? ''); @endphp
                                <tr style="border-bottom: 1px solid rgba(148,163,184,0.14);">
                                    <td style="padding: 0.5rem; font-family: monospace; font-weight: 600;">{{ $ip ?: '—' }}</td>
                                    <td style="padding: 0.5rem; font-family: monospace;">{{ $alert['scenario'] ?? '—' }}</td>
                                    <td style="padding: 0.5rem;">{{ ($alert['source']['cn'] ?? '—') . (!empty($alert['source']['as_name']) ? ' · ' . $alert['source']['as_name'] : '') }}</td>
                                    <td style="padding: 0.5rem;">{{ $alert['events_count'] ?? 1 }}</td>
                                    <td style="padding: 0.5rem; opacity: 0.75;">{{ substr((string) ($alert['created_at'] ?? ''), 0, 19) }}</td>
                                    <td style="padding: 0.5rem; text-align: right; white-space: nowrap;">
                                        @if ($ip !== '')
                                            <x-filament::button type="button" size="xs" color="gray" wire:click="runIpInspect('{{ $ip }}')">Inspect</x-filament::button>
                                            <x-filament::button type="button" size="xs" color="danger" wire:click="addManualBan('{{ $ip }}')">Ban</x-filament::button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif

    {{-- TAB 3: ACTIVE DECISIONS --}}
    @if ($workspaceTab === 'decisions')
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('Aktive Sperren & Entscheidungen', 'Active Bans & Decisions') }}</x-slot>
            <div style="margin-bottom: 1rem; max-width: 360px;">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.live="decisionSearch" :placeholder="\App\Support\RivoLang::label('Nach IP, Szenario oder Herkunft filtern…', 'Filter by IP, scenario, or origin…')" />
                </x-filament::input.wrapper>
            </div>
            @php
                $dq = strtolower(trim($decisionSearch));
                $filteredDecisions = array_values(array_filter($liveDecisions, function (array $d) use ($dq): bool {
                    if ($dq === '') return true;
                    $hay = strtolower(($d['value'] ?? '') . ' ' . ($d['scenario'] ?? '') . ' ' . ($d['origin'] ?? '') . ' ' . ($d['type'] ?? ''));
                    return str_contains($hay, $dq);
                }));
            @endphp
            @if (empty($filteredDecisions))
                <p style="font-size: 0.875rem; opacity: 0.7;">{{ \App\Support\RivoLang::label('Aktuell keine aktiven Sperren.', 'No active bans right now.') }}</p>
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
                                <th style="padding: 0.5rem; text-align: right;">{{ \App\Support\RivoLang::label('Aktionen', 'Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($filteredDecisions as $dec)
                                @php $val = (string) ($dec['value'] ?? ''); @endphp
                                <tr style="border-bottom: 1px solid rgba(148,163,184,0.14);">
                                    <td style="padding: 0.5rem; font-family: monospace; font-weight: 600;">{{ $val }}</td>
                                    <td style="padding: 0.5rem;"><x-filament::badge color="danger">{{ $dec['type'] ?? 'ban' }}</x-filament::badge></td>
                                    <td style="padding: 0.5rem;">{{ $dec['duration'] ?? '—' }}</td>
                                    <td style="padding: 0.5rem; font-family: monospace;">{{ $dec['scenario'] ?? '—' }}</td>
                                    <td style="padding: 0.5rem;">{{ $dec['origin'] ?? 'crowdsec' }}</td>
                                    <td style="padding: 0.5rem; text-align: right; white-space: nowrap;">
                                        @if (filter_var($val, FILTER_VALIDATE_IP))
                                            <x-filament::button type="button" size="xs" color="gray" wire:click="runIpInspect('{{ $val }}')">Inspect</x-filament::button>
                                        @endif
                                        @if (!empty($dec['db_id']))
                                            <x-filament::button type="button" size="xs" color="danger" wire:click="removeDbDecision({{ (int) $dec['db_id'] }})">{{ \App\Support\RivoLang::label('Entsperren', 'Unban') }}</x-filament::button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif

    {{-- TAB 4: IP INSPECTOR --}}
    @if ($workspaceTab === 'inspector')
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('IP-Inspector (Decisions, Alerts, Allowlist & CTI)', 'IP Inspector (Decisions, Alerts, Allowlist & CTI)') }}</x-slot>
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
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
                    <x-filament::section>
                        <div style="font-size: 0.75rem; opacity: 0.65;">IP</div>
                        <div style="font-family: monospace; font-weight: 700; font-size: 1.1rem;">{{ $inspectResult['ip'] }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.75rem; opacity: 0.65;">{{ \App\Support\RivoLang::label('Aktive Sperren', 'Active Decisions') }}</div>
                        <div style="font-weight: 700; font-size: 1.1rem;">{{ count($inspectResult['decisions']) }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.75rem; opacity: 0.65;">{{ \App\Support\RivoLang::label('Verknüpfte Alerts', 'Linked Alerts') }}</div>
                        <div style="font-weight: 700; font-size: 1.1rem;">{{ count($inspectResult['alerts']) }}</div>
                    </x-filament::section>
                    <x-filament::section>
                        <div style="font-size: 0.75rem; opacity: 0.65;">Allowlist</div>
                        <div style="font-weight: 700; font-size: 1.1rem;">
                            {{ empty($inspectResult['allowlists']) ? \App\Support\RivoLang::label('Nein', 'No') : implode(', ', $inspectResult['allowlists']) }}
                        </div>
                    </x-filament::section>
                </div>

                @if (!empty($inspectResult['cti']))
                    <x-filament::section>
                        <x-slot name="heading">CrowdSec CTI Reputation</x-slot>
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

    {{-- TAB 5: ALLOWLISTS --}}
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

    {{-- TAB 6: HUB COLLECTIONS --}}
    @if ($workspaceTab === 'collections')
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\RivoLang::label('CrowdSec Hub-Collections', 'CrowdSec Hub Collections') }}</x-slot>
            @livewire('crowd-sec-collections-manager', ['serverId' => $serverId], key('cs-collections-' . $serverId))
        </x-filament::section>
    @endif

    {{-- TAB 7: LAPI & OPTIONAL EXTERNAL WEB UI --}}
    @if ($workspaceTab === 'external_ui')
        <div style="margin-bottom: 1.25rem;">
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\RivoLang::label('LAPI-Watcher, CTI & Optionale Externe CrowdSec Web UI', 'LAPI Watcher, CTI & Optional External CrowdSec Web UI') }}</x-slot>
                <x-slot name="description">
                    {{ \App\Support\RivoLang::label(
                        'Konfiguriere den lokalen CrowdSec-LAPI-Zugang für das native Dashboard sowie optional deine zentrale CrowdSec Web UI (z. B. Dokploy).',
                        'Configure local CrowdSec LAPI credentials for the native dashboard and optionally connect your central CrowdSec Web UI (e.g. Dokploy).'
                    ) }}
                </x-slot>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">CrowdSec LAPI URL</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="lapiUrl" placeholder="http://127.0.0.1:8085" />
                        </x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">LAPI Watcher Login</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="lapiLogin" placeholder="rivocp-panel" />
                        </x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">LAPI Watcher Password</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="password" wire:model="lapiPassword" autocomplete="new-password" placeholder="••••••••" />
                        </x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">CrowdSec CTI API Key (optional)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="password" wire:model="ctiApiKey" autocomplete="new-password" placeholder="CTI v2 Smoke API Key" />
                        </x-filament::input.wrapper>
                    </div>

                    @if ($dockerAvailable)
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">{{ \App\Support\RivoLang::label('Externe Web UI Modus', 'External Web UI Mode') }}</label>
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model.live="deploymentMode">
                                    <option value="external">{{ \App\Support\RivoLang::label('Externe / Zentrale Instanz verbinden', 'Connect External / Central Instance') }}</option>
                                    <option value="local_docker">{{ \App\Support\RivoLang::label('Lokal per Docker deployen', 'Deploy Locally via Docker') }}</option>
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>
                    @endif

                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">{{ \App\Support\RivoLang::label('Externe CrowdSec Web UI URL (optional)', 'External CrowdSec Web UI URL (optional)') }}</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="url" wire:model="baseUrl" placeholder="https://crowdsec.example.com" />
                        </x-filament::input.wrapper>
                    </div>

                    @if ($deploymentMode === 'local_docker' && $dockerAvailable)
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">Docker Image</label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="text" wire:model="dockerImage" />
                            </x-filament::input.wrapper>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">Loopback Port (127.0.0.1)</label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="number" min="1024" max="65535" wire:model="localPort" />
                            </x-filament::input.wrapper>
                        </div>
                    @else
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                                {{ \App\Support\RivoLang::label('Fleet-Enrollment-Token (crowdsec-node-agent)', 'Fleet Enrollment Token (crowdsec-node-agent)') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="password" wire:model="enrollmentToken" autocomplete="new-password" placeholder="cswui_enroll_..." />
                            </x-filament::input.wrapper>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                                {{ \App\Support\RivoLang::label('Node-Agent Port (Standard 8097)', 'Node Agent Port (Default 8097)') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="number" min="1024" max="65535" wire:model="agentPort" />
                            </x-filament::input.wrapper>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.35rem;">
                                {{ \App\Support\RivoLang::label('Erlaubte Hub-IP (optional, UFW)', 'Allowed Hub IP (optional, UFW)') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input type="text" wire:model="agentAllowedIp" placeholder="135.125.155.72" />
                            </x-filament::input.wrapper>
                        </div>
                    @endif
                </div>

                @if (! $dockerAvailable)
                    <p style="font-size: 0.8125rem; opacity: 0.7; margin-top: 0.75rem;">
                        {{ \App\Support\RivoLang::label(
                            'Hinweis: Docker ist auf diesem Server nicht installiert — lokale Container-Deployments sind daher automatisch ausgeblendet.',
                            'Note: Docker is not installed on this server — local container deployment options are automatically hidden.'
                        ) }}
                    </p>
                @endif

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1.5rem; margin-top: 1rem;">
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                        <x-filament::input.checkbox wire:model="enabled" />
                        <span>{{ \App\Support\RivoLang::label('Externe Web UI aktivieren', 'Enable external Web UI') }}</span>
                    </label>
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                        <x-filament::input.checkbox wire:model="embedInPanel" />
                        <span>{{ \App\Support\RivoLang::label('Im Tab einbetten (Iframe)', 'Embed in tab (iframe)') }}</span>
                    </label>
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 1.25rem;">
                    <x-filament::button type="button" wire:click="saveSettings" icon="heroicon-o-check">
                        {{ \App\Support\RivoLang::label('Speichern', 'Save') }}
                    </x-filament::button>
                    @if ($baseUrl !== '')
                        <x-filament::button type="button" color="gray" wire:click="testConnection" icon="heroicon-o-signal">
                            {{ \App\Support\RivoLang::label('Verbindung testen', 'Test Connection') }}
                        </x-filament::button>
                        <x-filament::button tag="a" :href="$baseUrl" target="_blank" rel="noopener noreferrer" color="gray" icon="heroicon-o-arrow-top-right-on-square">
                            {{ \App\Support\RivoLang::label('In neuem Tab öffnen', 'Open in New Tab') }}
                        </x-filament::button>
                    @endif
                    @if ($deploymentMode === 'local_docker' && $dockerAvailable)
                        <x-filament::button type="button" color="success" wire:click="deployLocalContainer" icon="heroicon-o-rocket-launch">
                            {{ \App\Support\RivoLang::label('Container deployen', 'Deploy Container') }}
                        </x-filament::button>
                        <x-filament::button type="button" color="danger" wire:click="uninstallLocalContainer" icon="heroicon-o-trash">
                            {{ \App\Support\RivoLang::label('Container entfernen', 'Remove Container') }}
                        </x-filament::button>
                    @elseif ($baseUrl !== '')
                        <x-filament::button type="button" color="info" wire:click="enrollNode" icon="heroicon-o-link">
                            {{ \App\Support\RivoLang::label('Server per Fleet-Agent anmelden', 'Enroll Server via Fleet Agent') }}
                        </x-filament::button>
                    @endif
                </div>
            </x-filament::section>
        </div>

        @if ($isConfigured && $embedInPanel && $baseUrl !== '')
            <div style="overflow: hidden; border-radius: 0.75rem; border: 1px solid var(--rivo-border, #e4e4e7); background: var(--rivo-surface, #ffffff);">
                <iframe
                    src="{{ $baseUrl }}"
                    title="CrowdSec Web UI"
                    style="width: 100%; height: 74vh; border: 0; display: block;"
                    sandbox="allow-same-origin allow-scripts allow-forms allow-popups allow-downloads"
                    referrerpolicy="no-referrer"
                ></iframe>
            </div>
        @endif
    @endif
</x-filament-panels::page>
