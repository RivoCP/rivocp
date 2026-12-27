<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Full-width Wrapping 4-Tab Workspace Navigation --}}
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                <x-filament::button
                    size="sm"
                    :color="$workspaceTab === 'overview' ? 'primary' : 'gray'"
                    :outlined="$workspaceTab !== 'overview'"
                    icon="heroicon-o-cpu-chip"
                    wire:click="setTab('overview')"
                >
                    {{ app()->getLocale() === 'de' ? 'Übersicht & Engine' : 'Overview & Engine' }}
                </x-filament::button>

                <x-filament::button
                    size="sm"
                    :color="$workspaceTab === 'stacks' ? 'primary' : 'gray'"
                    :outlined="$workspaceTab !== 'stacks'"
                    icon="heroicon-o-square-3-stack-3d"
                    wire:click="setTab('stacks')"
                >
                    Stacks
                </x-filament::button>

                <x-filament::button
                    size="sm"
                    :color="$workspaceTab === 'containers' ? 'primary' : 'gray'"
                    :outlined="$workspaceTab !== 'containers'"
                    icon="heroicon-o-cube"
                    wire:click="setTab('containers')"
                >
                    {{ app()->getLocale() === 'de' ? 'Container' : 'Containers' }} ({{ $host['containers_running'] }}/{{ $host['containers_total'] }})
                </x-filament::button>

                <x-filament::button
                    size="sm"
                    :color="$workspaceTab === 'resources' ? 'primary' : 'gray'"
                    :outlined="$workspaceTab !== 'resources'"
                    icon="heroicon-o-circle-stack"
                    wire:click="setTab('resources')"
                >
                    {{ app()->getLocale() === 'de' ? 'Images, Volumes & Netzwerke' : 'Images, Volumes & Networks' }}
                </x-filament::button>
            </div>

            <div class="flex items-center gap-2 text-xs">
                @if($host['running'])
                    <x-filament::badge color="success" icon="heroicon-m-check-circle">
                        Docker {{ $host['version'] }}
                    </x-filament::badge>
                @elseif($host['installed'] && $host['systemd_active'] && ! $host['socket_accessible'])
                    <x-filament::badge color="warning" icon="heroicon-m-exclamation-triangle">
                        Daemon aktiv · Socket-Rechte fehlen
                    </x-filament::badge>
                @elseif($host['installed'])
                    <x-filament::badge color="danger" icon="heroicon-m-x-circle">
                        Docker gestoppt
                    </x-filament::badge>
                @else
                    <x-filament::badge color="warning" icon="heroicon-m-exclamation-triangle">
                        Nicht installiert
                    </x-filament::badge>
                @endif
            </div>
        </div>

        {{-- TAB 1: OVERVIEW & ENGINE --}}
        @if($workspaceTab === 'overview')
            {{-- Smart Action Banner when Docker needs attention --}}
            @if(! $host['installed'])
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-amber-300/60 bg-amber-50/70 dark:border-amber-500/30 dark:bg-amber-950/30 p-4">
                    <div>
                        <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200">Docker Engine ist noch nicht installiert</h3>
                        <p class="mt-0.5 text-xs text-amber-800/80 dark:text-amber-300/80">Installiere Docker Engine &amp; Docker Compose v2 per 1-Klick über <code>rivocpd</code>.</p>
                    </div>
                    <x-filament::button color="warning" size="sm" wire:click="runHostOperation('docker_install', [], 'Docker-Installation eingereiht')">
                        Docker Engine installieren
                    </x-filament::button>
                </div>
            @elseif($host['systemd_active'] && ! $host['socket_accessible'])
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-amber-300/60 bg-amber-50/70 dark:border-amber-500/30 dark:bg-amber-950/30 p-4">
                    <div>
                        <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200">Docker läuft, aber das Panel hat keinen Socket-Zugriff</h3>
                        <p class="mt-0.5 text-xs text-amber-800/80 dark:text-amber-300/80">Füge den Panel-Benutzer <code>rivocp</code> zur <code>docker</code>-Gruppe hinzu, damit Live-Container, Images &amp; Logs ausgelesen werden können.</p>
                    </div>
                    <x-filament::button color="warning" size="sm" wire:click="runHostOperation('docker_fix_socket', [], 'Socket-Berechtigung wird repariert')">
                        Socket-Zugriff reparieren
                    </x-filament::button>
                </div>
            @elseif(! $host['running'])
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-red-300/60 bg-red-50/70 dark:border-red-500/30 dark:bg-red-950/30 p-4">
                    <div>
                        <h3 class="text-sm font-semibold text-red-900 dark:text-red-200">Docker Engine ist aktuell gestoppt</h3>
                        <p class="mt-0.5 text-xs text-red-800/80 dark:text-red-300/80">Starte den <code>docker.service</code> Daemon per 1-Klick über <code>rivocpd</code>.</p>
                    </div>
                    <x-filament::button color="success" size="sm" wire:click="runHostOperation('docker_start', [], 'Docker-Start eingereiht')">
                        Docker starten
                    </x-filament::button>
                </div>
            @endif

            {{-- 4 KPI Cards --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-1.5">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Docker Engine</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ $host['version'] !== '' ? 'v' . $host['version'] : ($host['installed'] ? 'Installiert' : '—') }}
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                        Compose: <span class="font-mono">{{ $host['compose_version'] ?: '—' }}</span>
                        @if($host['api_version'])
                            · API <span class="font-mono">{{ $host['api_version'] }}</span>
                        @endif
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-1.5">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Container</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ $host['containers_running'] }} <span class="text-xs font-normal text-gray-500">/ {{ $host['containers_total'] }} gesamt</span>
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                        Gestoppt: {{ $host['containers_stopped'] }} · Pausiert: {{ $host['containers_paused'] }}
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-1.5">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Images &amp; Volumes</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ $host['images'] }} <span class="text-xs font-normal text-gray-500">Images</span>
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                        {{ $host['volumes'] }} Volumes · {{ $host['networks'] }} Netzwerke
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-1.5">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Storage &amp; Host</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ $host['storage_driver'] ?: '—' }}
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                        @if($host['cgroup_version']) Cgroup v{{ $host['cgroup_version'] }} @endif
                        @if($host['cpus'] > 0) · {{ $host['cpus'] }} vCPU · {{ $host['mem_total_gb'] }} GB RAM @endif
                    </div>
                </div>
            </div>

            {{-- Engine Details & Disk Usage --}}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <x-filament::section compact>
                    <x-slot name="heading">Engine-Details &amp; Steuerung</x-slot>
                    <div class="space-y-2 text-xs text-gray-600 dark:text-gray-300">
                        <div class="flex justify-between gap-2 border-b border-gray-100 dark:border-white/5 pb-1.5">
                            <span class="text-gray-500">Root-Verzeichnis</span>
                            <code class="font-mono">{{ $host['docker_root_dir'] }}</code>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-gray-100 dark:border-white/5 pb-1.5">
                            <span class="text-gray-500">Betriebssystem</span>
                            <span>{{ $host['os_name'] ?: '—' }}</span>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-gray-100 dark:border-white/5 pb-1.5">
                            <span class="text-gray-500">Kernel</span>
                            <code class="font-mono">{{ $host['kernel_version'] ?: '—' }}</code>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if($host['installed'])
                            <button type="button" wire:click="runHostOperation('docker_restart', [], 'Docker-Neustart eingereiht')" wire:confirm="Docker-Daemon wirklich neu starten?" class="rounded-lg border border-gray-300 dark:border-white/15 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5 cursor-pointer">
                                Daemon neu starten
                            </button>
                            <button type="button" wire:click="runHostOperation('docker_fix_socket', [], 'Socket-Berechtigung wird repariert')" class="rounded-lg border border-gray-300 dark:border-white/15 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5 cursor-pointer">
                                Socket-Rechte prüfen
                            </button>
                        @endif
                    </div>
                </x-filament::section>

                <x-filament::section compact>
                    <x-slot name="heading">Speicherverbrauch (docker system df)</x-slot>
                    @if(count($host['disk_usage']) > 0)
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                                        <th class="pb-2 font-medium">Typ</th>
                                        <th class="pb-2 font-medium">Gesamt</th>
                                        <th class="pb-2 font-medium">Größe</th>
                                        <th class="pb-2 font-medium">Bereinigbar</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    @foreach($host['disk_usage'] as $df)
                                        <tr>
                                            <td class="py-1.5 font-medium text-gray-900 dark:text-white">{{ $df['type'] }}</td>
                                            <td class="py-1.5 font-mono text-gray-600 dark:text-gray-300">{{ $df['active'] }}/{{ $df['total'] }}</td>
                                            <td class="py-1.5 font-mono text-gray-700 dark:text-gray-200">{{ $df['size'] }}</td>
                                            <td class="py-1.5 font-mono text-emerald-600 dark:text-emerald-400">{{ $df['reclaimable'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-xs text-gray-500 dark:text-gray-400">Speicherdaten verfügbar, sobald die Docker Engine aktiv und erreichbar ist.</p>
                    @endif
                </x-filament::section>
            </div>

            {{-- Quick-Start Curated Templates --}}
            <x-filament::section>
                <x-slot name="heading">Schnellstart: Kuratierte 1-Klick Docker-Templates</x-slot>
                <x-slot name="description">Wähle eine vorgeprüfte Vorlage mit gepinnten DB-Versionen, automatischen Secrets und 127.0.0.1-Reverse-Proxy-Port — oder importiere eine eigene Compose-URL.</x-slot>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($quickTemplates as $tplKey => $tpl)
                        <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-3">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-primary-600 dark:text-primary-400">{{ $tpl['category'] }}</span>
                                    <span class="font-mono text-[10px] text-gray-400">RAM {{ $tpl['memory'] }}</span>
                                </div>
                                <h4 class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $tpl['label'] }}</h4>
                            </div>
                            <div>
                                <a
                                    href="{{ $createStackBaseUrl }}?template={{ urlencode($tplKey) }}"
                                    class="inline-flex items-center gap-1 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-500"
                                >
                                    Als Stack anlegen →
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 2: MANAGED STACKS (Filament Table) --}}
        @if($workspaceTab === 'stacks')
            {{ $this->table }}
        @endif

        {{-- TAB 3: LIVE CONTAINERS --}}
        @if($workspaceTab === 'containers')
            <x-filament::section>
                <x-slot name="heading">Live-Container auf dem Host</x-slot>
                <x-slot name="description">Alle laufenden und gestoppten Docker-Container direkt vom Host-Daemon.</x-slot>

                @if(count($containers) === 0)
                    <div class="rounded-xl border border-dashed border-gray-300 dark:border-white/15 p-8 text-center text-xs text-gray-500 dark:text-gray-400">
                        Keine Container gefunden (oder Docker Engine ist gestoppt).
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                                    <th class="pb-2 font-medium">Name</th>
                                    <th class="pb-2 font-medium">Image</th>
                                    <th class="pb-2 font-medium">Status</th>
                                    <th class="pb-2 font-medium">Ports</th>
                                    <th class="pb-2 font-medium text-right">Aktionen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach($containers as $c)
                                    <tr>
                                        <td class="py-2 font-semibold text-gray-900 dark:text-white">{{ $c['name'] }}</td>
                                        <td class="py-2 font-mono text-gray-600 dark:text-gray-300">{{ $c['image'] }}</td>
                                        <td class="py-2">
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $c['state'] === 'running' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-gray-500/15 text-gray-600 dark:text-gray-400' }}">
                                                {{ $c['status'] ?: $c['state'] }}
                                            </span>
                                        </td>
                                        <td class="py-2 font-mono text-[11px] text-gray-500">{{ $c['ports'] ?: '—' }}</td>
                                        <td class="py-2 text-right space-x-1.5 whitespace-nowrap">
                                            <button type="button" wire:click="viewContainerLogs('{{ $c['id'] }}')" class="rounded border border-gray-300 dark:border-white/15 px-2 py-1 text-[11px] font-medium hover:bg-gray-50 dark:hover:bg-white/5 cursor-pointer">Logs</button>
                                            <button type="button" wire:click="containerAction('{{ $c['id'] }}', 'docker_container_restart')" class="rounded border border-amber-400/40 px-2 py-1 text-[11px] font-medium text-amber-700 dark:text-amber-300 hover:bg-amber-500/10 cursor-pointer">Neustart</button>
                                            @if($c['state'] === 'running')
                                                <button type="button" wire:click="containerAction('{{ $c['id'] }}', 'docker_container_stop')" class="rounded border border-red-400/40 px-2 py-1 text-[11px] font-medium text-red-600 dark:text-red-400 hover:bg-red-500/10 cursor-pointer">Stop</button>
                                            @else
                                                <button type="button" wire:click="containerAction('{{ $c['id'] }}', 'docker_container_start')" class="rounded border border-emerald-400/40 px-2 py-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500/10 cursor-pointer">Start</button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($selectedLogContainer)
                    <div class="mt-4 rounded-xl border border-gray-200 dark:border-white/10 bg-gray-950 p-4 text-xs text-gray-100">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="font-mono font-semibold text-emerald-400">Logs: {{ $selectedLogContainer }}</span>
                            <button type="button" wire:click="closeContainerLogs" class="rounded bg-white/10 px-2 py-0.5 text-[11px] hover:bg-white/20 cursor-pointer">Schließen</button>
                        </div>
                        <pre class="max-h-80 overflow-auto font-mono text-[11px] leading-relaxed whitespace-pre-wrap">{{ $containerLogsOutput }}</pre>
                    </div>
                @endif
            </x-filament::section>
        @endif

        {{-- TAB 4: IMAGES, VOLUMES & NETWORKS --}}
        @if($workspaceTab === 'resources')
            <div class="space-y-6">
                <x-filament::section compact>
                    <x-slot name="heading">Lokale Images ({{ count($images) }})</x-slot>
                    @if(count($images) === 0)
                        <p class="text-xs text-gray-500">Keine lokalen Images vorhanden.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                                        <th class="pb-2 font-medium">Repository</th>
                                        <th class="pb-2 font-medium">Tag</th>
                                        <th class="pb-2 font-medium">Größe</th>
                                        <th class="pb-2 font-medium">Alter</th>
                                        <th class="pb-2 font-medium text-right">Aktion</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    @foreach($images as $img)
                                        <tr>
                                            <td class="py-1.5 font-mono font-medium text-gray-900 dark:text-white">{{ $img['repository'] }}</td>
                                            <td class="py-1.5 font-mono text-gray-600 dark:text-gray-300">{{ $img['tag'] }}</td>
                                            <td class="py-1.5 font-mono text-gray-600 dark:text-gray-300">{{ $img['size'] }}</td>
                                            <td class="py-1.5 text-gray-500">{{ $img['created'] }}</td>
                                            <td class="py-1.5 text-right">
                                                <button type="button" wire:click="removeImage('{{ $img['id'] }}')" wire:confirm="Image {{ $img['repository'] }}:{{ $img['tag'] }} löschen?" class="rounded border border-red-400/40 px-2 py-0.5 text-[11px] text-red-600 dark:text-red-400 hover:bg-red-500/10 cursor-pointer">Löschen</button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <x-filament::section compact>
                        <x-slot name="heading">Volumes ({{ count($volumes) }})</x-slot>
                        @if(count($volumes) === 0)
                            <p class="text-xs text-gray-500">Keine benannten Volumes vorhanden.</p>
                        @else
                            <div class="space-y-1.5 text-xs">
                                @foreach($volumes as $v)
                                    <div class="flex items-center justify-between gap-2 border-b border-gray-100 dark:border-white/5 pb-1.5">
                                        <span class="font-mono font-medium text-gray-900 dark:text-white truncate">{{ $v['name'] }}</span>
                                        <span class="rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[10px] text-gray-500">{{ $v['driver'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-filament::section>

                    <x-filament::section compact>
                        <x-slot name="heading">Netzwerke ({{ count($networks) }})</x-slot>
                        @if(count($networks) === 0)
                            <p class="text-xs text-gray-500">Keine Netzwerke vorhanden.</p>
                        @else
                            <div class="space-y-1.5 text-xs">
                                @foreach($networks as $n)
                                    <div class="flex items-center justify-between gap-2 border-b border-gray-100 dark:border-white/5 pb-1.5">
                                        <span class="font-mono font-medium text-gray-900 dark:text-white">{{ $n['name'] }}</span>
                                        <span class="rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[10px] text-gray-500">{{ $n['driver'] }} · {{ $n['scope'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-filament::section>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
