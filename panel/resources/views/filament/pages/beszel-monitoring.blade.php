@php
    use App\Filament\Pages\BeszelMonitoringPage;
    use App\Support\RivoLang;

    $systems = $summary['systems'] ?? [];
    $selected = $this->selectedSystem;
    $filteredServices = $this->filteredServices;
    $failedCount = count(array_filter($systemdServices, fn ($s) => $s['is_failed']));
    $runningCount = count(array_filter($systemdServices, fn ($s) => $s['is_active'] && $s['sub'] === 'running'));
@endphp

<x-filament-panels::page>
    @if (! $isConfigured)
        <x-filament::section>
            <x-slot name="heading">{{ RivoLang::label('Server-Monitoring noch nicht aktiviert', 'Server Monitoring not enabled yet') }}</x-slot>
            <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                {{ RivoLang::label(
                    'Aktiviere den Monitoring-Hub unter System → SnappyMail & Beszel SSO oder installiere ihn direkt über den RivoCP AutoInstaller (--beszel).',
                    'Enable the monitoring hub under System → SnappyMail & Beszel SSO or install it via the RivoCP AutoInstaller (--beszel).'
                ) }}
            </p>
            <x-filament::button tag="a" :href="\App\Filament\Pages\IntegratedServicesPage::getUrl()" icon="heroicon-o-cog-6-tooth">
                {{ RivoLang::label('Jetzt konfigurieren', 'Configure now') }}
            </x-filament::button>
        </x-filament::section>
    @else
        <div wire:poll.30s="loadMonitoringData" class="space-y-5">
            {{-- Top Bar: Status + Actions --}}
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <x-filament::badge :color="$hubOnline ? 'success' : 'danger'">
                        {{ $hubOnline
                            ? RivoLang::label('Monitoring-Hub aktiv', 'Monitoring Hub Online')
                            : RivoLang::label('Monitoring-Hub nicht erreichbar', 'Monitoring Hub Offline') }}
                    </x-filament::badge>
                    @if ($hubVersion !== '')
                        <x-filament::badge color="gray">Beszel v{{ $hubVersion }}</x-filament::badge>
                    @endif
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $summary['nodes_online'] ?? 0 }} / {{ $summary['nodes_total'] ?? 0 }} {{ RivoLang::label('Server online', 'servers online') }}
                    </span>
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <x-filament::button type="button" size="sm" color="gray" wire:click="refreshNow" icon="heroicon-o-arrow-path">
                        {{ RivoLang::label('Aktualisieren', 'Refresh') }}
                    </x-filament::button>
                    <x-filament::button type="button" size="sm" color="gray" wire:click="syncUsers" icon="heroicon-o-users">
                        {{ RivoLang::label('Nutzer syncen', 'Sync Users') }}
                    </x-filament::button>
                    @if ($ssoUrl)
                        <x-filament::button tag="a" size="sm" color="primary" :href="$ssoUrl" target="_blank" rel="noopener noreferrer" icon="heroicon-o-arrow-top-right-on-square">
                            {{ RivoLang::label('Beszel Hub (SSO)', 'Open Beszel Hub') }}
                        </x-filament::button>
                    @endif
                </div>
            </div>

            {{-- Fleet KPI Row --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 0.85rem;">
                <x-filament::section compact>
                    <div class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ RivoLang::label('Server-Flotte', 'Server Fleet') }}</div>
                    <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                        {{ $summary['nodes_online'] ?? 0 }} <span class="text-sm font-normal text-gray-400">/ {{ $summary['nodes_total'] ?? 0 }}</span>
                    </div>
                    <div class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ RivoLang::label('Live verbunden', 'Connected live') }}</div>
                </x-filament::section>

                <x-filament::section compact>
                    <div class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ RivoLang::label('CPU-Auslastung (Ø)', 'CPU Usage (Avg)') }}</div>
                    <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format((float) ($summary['cpu_pct'] ?? 0), 1, ',', '.') }} %</div>
                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                        <div class="h-full rounded-full bg-sky-500" style="width: {{ min(100, max(2, (float) ($summary['cpu_pct'] ?? 0))) }}%"></div>
                    </div>
                </x-filament::section>

                <x-filament::section compact>
                    <div class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ RivoLang::label('Arbeitsspeicher (Ø)', 'Memory (Avg)') }}</div>
                    <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format((float) ($summary['mem_pct'] ?? 0), 1, ',', '.') }} %</div>
                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, max(2, (float) ($summary['mem_pct'] ?? 0))) }}%"></div>
                    </div>
                </x-filament::section>

                <x-filament::section compact>
                    <div class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ RivoLang::label('Festplatte (Ø)', 'Disk (Avg)') }}</div>
                    <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format((float) ($summary['disk_pct'] ?? 0), 1, ',', '.') }} %</div>
                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                        <div class="h-full rounded-full bg-violet-500" style="width: {{ min(100, max(2, (float) ($summary['disk_pct'] ?? 0))) }}%"></div>
                    </div>
                </x-filament::section>

                <x-filament::section compact>
                    <div class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ RivoLang::label('Netzwerk gesamt', 'Total Network') }}</div>
                    <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                        {{ BeszelMonitoringPage::formatBytesPerSec((int) round(((float) ($summary['net_mb_s'] ?? 0)) * 1048576)) }}
                    </div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ RivoLang::label('Aktueller Durchsatz', 'Current throughput') }}</div>
                </x-filament::section>
            </div>

            {{-- Native Filament 5 Tabs --}}
            <x-filament::tabs>
                <x-filament::tabs.item
                    :active="$activeTab === 'overview'"
                    wire:click="$set('activeTab', 'overview')"
                    icon="heroicon-o-server-stack"
                    :badge="count($systems)"
                >
                    {{ RivoLang::label('Flotte & Übersicht', 'Fleet & Overview') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'charts'"
                    wire:click="$set('activeTab', 'charts')"
                    icon="heroicon-o-chart-bar"
                >
                    {{ RivoLang::label('Verlaufs-Charts', 'Historical Charts') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'services'"
                    wire:click="$set('activeTab', 'services')"
                    icon="heroicon-o-cpu-chip"
                    :badge="count($systemdServices)"
                    :badge-color="$failedCount > 0 ? 'danger' : 'gray'"
                >
                    {{ RivoLang::label('Systemd-Dienste', 'Systemd Services') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'alerts'"
                    wire:click="$set('activeTab', 'alerts')"
                    icon="heroicon-o-bell-alert"
                    :badge="count($alerts)"
                >
                    {{ RivoLang::label('Alarme & Nodes', 'Alerts & Nodes') }}
                </x-filament::tabs.item>
            </x-filament::tabs>

            {{-- TAB 1: FLEET & OVERVIEW --}}
            @if ($activeTab === 'overview')
                <x-filament::section>
                    <x-slot name="heading">{{ RivoLang::label('Überwachte Server', 'Monitored Servers') }}</x-slot>
                    <x-slot name="description">{{ RivoLang::label('Klicke auf einen Server, um Verlaufs-Charts, Kerne & Systemd-Dienste anzuzeigen.', 'Click any server to inspect historical charts, CPU cores & systemd services.') }}</x-slot>

                    @if (empty($systems))
                        <div class="py-8 text-center text-sm text-gray-500">
                            {{ RivoLang::label('Noch keine Server im Monitoring-Hub registriert.', 'No servers registered in the monitoring hub yet.') }}
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                                    <tr>
                                        <th class="py-2.5 pr-4">{{ RivoLang::label('Server', 'Server') }}</th>
                                        <th class="py-2.5 pr-4">CPU</th>
                                        <th class="py-2.5 pr-4">{{ RivoLang::label('Arbeitsspeicher', 'Memory') }}</th>
                                        <th class="py-2.5 pr-4">{{ RivoLang::label('Festplatte', 'Disk') }}</th>
                                        <th class="py-2.5 pr-4">{{ RivoLang::label('Systemlast', 'Load') }}</th>
                                        <th class="py-2.5 pr-4">{{ RivoLang::label('Netzwerk', 'Network') }}</th>
                                        <th class="py-2.5 pr-4">{{ RivoLang::label('Dienste', 'Services') }}</th>
                                        <th class="py-2.5 pr-4">{{ RivoLang::label('Laufzeit', 'Uptime') }}</th>
                                        <th class="py-2.5 text-right">{{ RivoLang::label('Aktionen', 'Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                    @foreach ($systems as $sys)
                                        @php
                                            $isUp = $sys['status'] === 'up';
                                            $isSelected = $sys['id'] === $selectedSystemId;
                                            $cpuColor = $sys['cpu'] >= 85 ? 'bg-red-500' : ($sys['cpu'] >= 65 ? 'bg-amber-500' : 'bg-sky-500');
                                            $memColor = $sys['mem'] >= 88 ? 'bg-red-500' : ($sys['mem'] >= 72 ? 'bg-amber-500' : 'bg-emerald-500');
                                            $diskColor = $sys['disk'] >= 85 ? 'bg-red-500' : ($sys['disk'] >= 70 ? 'bg-amber-500' : 'bg-violet-500');
                                        @endphp
                                        <tr
                                            wire:click="selectSystem('{{ $sys['id'] }}')"
                                            class="cursor-pointer transition {{ $isSelected ? 'bg-primary-50/50 dark:bg-primary-950/20' : 'hover:bg-gray-50 dark:hover:bg-white/[0.03]' }}"
                                        >
                                            <td class="py-3 pr-4">
                                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                                    <span class="inline-block h-2.5 w-2.5 rounded-full {{ $isUp ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                                                    <div>
                                                        <div class="font-semibold text-gray-900 dark:text-white">{{ $sys['name'] }}</div>
                                                        <div class="font-mono text-[11px] text-gray-500">{{ $sys['host'] }}:{{ $sys['port'] }} @if($sys['cores']) · {{ $sys['cores'] }} {{ RivoLang::label('Kerne', 'Cores') }} @endif</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 pr-4">
                                                <div class="font-mono text-xs font-medium">{{ number_format($sys['cpu'], 1, ',', '.') }}%</div>
                                                <div class="mt-1 h-1.5 w-20 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                                                    <div class="h-full rounded-full {{ $cpuColor }}" style="width: {{ min(100, max(3, $sys['cpu'])) }}%"></div>
                                                </div>
                                            </td>
                                            <td class="py-3 pr-4">
                                                <div class="font-mono text-xs font-medium">{{ number_format($sys['mem'], 1, ',', '.') }}%</div>
                                                <div class="mt-1 h-1.5 w-20 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                                                    <div class="h-full rounded-full {{ $memColor }}" style="width: {{ min(100, max(3, $sys['mem'])) }}%"></div>
                                                </div>
                                            </td>
                                            <td class="py-3 pr-4">
                                                <div class="font-mono text-xs font-medium">{{ number_format($sys['disk'], 1, ',', '.') }}%</div>
                                                <div class="mt-1 h-1.5 w-20 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                                                    <div class="h-full rounded-full {{ $diskColor }}" style="width: {{ min(100, max(3, $sys['disk'])) }}%"></div>
                                                </div>
                                            </td>
                                            <td class="py-3 pr-4 font-mono text-xs text-gray-600 dark:text-gray-300">
                                                {{ number_format($sys['load'][0], 2, ',', '.') }} · {{ number_format($sys['load'][1], 2, ',', '.') }} · {{ number_format($sys['load'][2], 2, ',', '.') }}
                                            </td>
                                            <td class="py-3 pr-4 font-mono text-xs text-gray-700 dark:text-gray-200">
                                                {{ BeszelMonitoringPage::formatBytesPerSec($sys['net_bps']) }}
                                            </td>
                                            <td class="py-3 pr-4">
                                                <x-filament::badge :color="$sys['services_failed'] > 0 ? 'danger' : 'success'" size="sm">
                                                    {{ $sys['services_active'] }} {{ RivoLang::label('aktiv', 'active') }}
                                                    @if ($sys['services_failed'] > 0)
                                                        · {{ $sys['services_failed'] }} {{ RivoLang::label('Fehler', 'failed') }}
                                                    @endif
                                                </x-filament::badge>
                                            </td>
                                            <td class="py-3 pr-4 font-mono text-xs text-gray-600 dark:text-gray-300">
                                                {{ BeszelMonitoringPage::formatUptime($sys['uptime_sec']) }}
                                            </td>
                                            <td class="py-3 text-right">
                                                <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                                    <x-filament::button size="xs" color="gray" wire:click.stop="selectSystem('{{ $sys['id'] }}', 'charts')" icon="heroicon-o-chart-bar">
                                                        Charts
                                                    </x-filament::button>
                                                    <x-filament::button size="xs" color="gray" wire:click.stop="selectSystem('{{ $sys['id'] }}', 'services')" icon="heroicon-o-cpu-chip">
                                                        {{ RivoLang::label('Dienste', 'Services') }}
                                                    </x-filament::button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>

                {{-- Selected Server Core Breakdown & Quick Mini-Charts --}}
                @if ($selected && ! empty($statPoints))
                    @php
                        $cpuSeries = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'cpu', 100.0);
                        $memSeries = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'mem', 100.0);
                        $lastPoint = $statPoints[count($statPoints) - 1];
                    @endphp
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1rem;">
                        <x-filament::section compact>
                            <x-slot name="heading">{{ $selected['name'] }} — {{ RivoLang::label('CPU-Verlauf (1h)', 'CPU History (1h)') }}</x-slot>
                            <x-slot name="headerEnd">
                                <span class="font-mono text-sm font-bold text-sky-600 dark:text-sky-400">{{ number_format($cpuSeries['current'], 1, ',', '.') }}%</span>
                            </x-slot>
                            <svg viewBox="0 0 480 120" class="h-28 w-full overflow-visible" preserveAspectRatio="none">
                                <polygon points="{{ $cpuSeries['area'] }}" fill="rgba(14, 165, 233, 0.16)" />
                                <polyline points="{{ $cpuSeries['line'] }}" fill="none" stroke="#0ea5e9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="mt-2 flex items-center justify-between text-[11px] font-mono text-gray-500">
                                <span>{{ $cpuSeries['start'] }}</span>
                                <span>Min {{ $cpuSeries['min'] }}% · Ø {{ $cpuSeries['avg'] }}% · Max {{ $cpuSeries['max'] }}%</span>
                                <span>{{ $cpuSeries['end'] }}</span>
                            </div>
                            @if (! empty($latestCores))
                                <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                                    <div class="text-[11px] font-medium text-gray-500 mb-2">{{ RivoLang::label('Auslastung pro CPU-Kern', 'Per-Core CPU Usage') }}</div>
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(75px, 1fr)); gap: 0.5rem;">
                                        @foreach ($latestCores as $idx => $corePct)
                                            <div class="rounded-lg border border-gray-200 dark:border-gray-800 px-2 py-1.5">
                                                <div class="flex justify-between text-[10px] font-mono text-gray-500">
                                                    <span>#{{ $idx }}</span>
                                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $corePct }}%</span>
                                                </div>
                                                <div class="mt-1 h-1 w-full rounded-full bg-gray-200 dark:bg-gray-800 overflow-hidden">
                                                    <div class="h-full bg-sky-500 rounded-full" style="width: {{ min(100, max(3, $corePct)) }}%"></div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </x-filament::section>

                        <x-filament::section compact>
                            <x-slot name="heading">{{ $selected['name'] }} — {{ RivoLang::label('RAM- & Speicher-Verlauf (1h)', 'Memory & Storage (1h)') }}</x-slot>
                            <x-slot name="headerEnd">
                                <span class="font-mono text-sm font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ number_format($lastPoint['mem_used_gb'], 2, ',', '.') }} / {{ number_format($lastPoint['mem_total_gb'], 2, ',', '.') }} GB
                                </span>
                            </x-slot>
                            <svg viewBox="0 0 480 120" class="h-28 w-full overflow-visible" preserveAspectRatio="none">
                                <polygon points="{{ $memSeries['area'] }}" fill="rgba(16, 185, 129, 0.16)" />
                                <polyline points="{{ $memSeries['line'] }}" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="mt-2 flex items-center justify-between text-[11px] font-mono text-gray-500">
                                <span>{{ $memSeries['start'] }}</span>
                                <span>Min {{ $memSeries['min'] }}% · Ø {{ $memSeries['avg'] }}% · Max {{ $memSeries['max'] }}%</span>
                                <span>{{ $memSeries['end'] }}</span>
                            </div>
                            <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600 dark:text-gray-300">
                                <span>{{ RivoLang::label('Festplatte belegt', 'Disk used') }}: <strong class="font-mono">{{ number_format($lastPoint['disk_used_gb'], 2, ',', '.') }} / {{ number_format($lastPoint['disk_total_gb'], 2, ',', '.') }} GB ({{ $lastPoint['disk'] }}%)</strong></span>
                                <span>Agent: <strong class="font-mono">v{{ $selected['agent_version'] ?: '—' }}</strong></span>
                            </div>
                        </x-filament::section>
                    </div>
                @endif
            @endif

            {{-- TAB 2: HISTORICAL CHARTS --}}
            @if ($activeTab === 'charts')
                @php
                    $cpuChart = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'cpu', 100.0);
                    $memChart = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'mem', 100.0);
                    $netRxChart = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'net_rx_kbs');
                    $netTxChart = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'net_tx_kbs');
                    $diskReadChart = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'disk_read_kbs');
                    $diskWriteChart = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'disk_write_kbs');
                    $loadChart = BeszelMonitoringPage::buildSeriesSvg($statPoints, 'load1');
                @endphp
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span class="text-xs font-medium text-gray-500">{{ RivoLang::label('Server:', 'Server:') }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:change="selectSystem($event.target.value)">
                                @foreach ($systems as $sys)
                                    <option value="{{ $sys['id'] }}" @selected($sys['id'] === $selectedSystemId)>{{ $sys['name'] }} ({{ $sys['host'] }})</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div style="display: inline-flex; gap: 0.25rem;">
                        @foreach (['1h' => '1 Std', '12h' => '12 Std', '24h' => '24 Std', '7d' => '7 Tage', '30d' => '30 Tage'] as $rk => $rl)
                            <x-filament::button
                                size="xs"
                                :color="$timeRange === $rk ? 'primary' : 'gray'"
                                wire:click="setTimeRange('{{ $rk }}')"
                            >
                                {{ RivoLang::label($rl, $rk) }}
                            </x-filament::button>
                        @endforeach
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1rem;">
                    {{-- CPU --}}
                    <x-filament::section compact>
                        <x-slot name="heading">{{ RivoLang::label('CPU-Auslastung (%)', 'CPU Utilization (%)') }}</x-slot>
                        <x-slot name="headerEnd"><span class="font-mono text-xs font-semibold text-sky-600 dark:text-sky-400">Aktuell {{ $cpuChart['current'] }}%</span></x-slot>
                        <svg viewBox="0 0 480 120" class="h-32 w-full overflow-visible" preserveAspectRatio="none">
                            <polygon points="{{ $cpuChart['area'] }}" fill="rgba(14, 165, 233, 0.16)" />
                            <polyline points="{{ $cpuChart['line'] }}" fill="none" stroke="#0ea5e9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="mt-2 flex justify-between text-[11px] font-mono text-gray-500">
                            <span>{{ $cpuChart['start'] }}</span>
                            <span>Min {{ $cpuChart['min'] }}% · Ø {{ $cpuChart['avg'] }}% · Max {{ $cpuChart['max'] }}%</span>
                            <span>{{ $cpuChart['end'] }}</span>
                        </div>
                    </x-filament::section>

                    {{-- RAM --}}
                    <x-filament::section compact>
                        <x-slot name="heading">{{ RivoLang::label('Arbeitsspeicher (%)', 'Memory Usage (%)') }}</x-slot>
                        <x-slot name="headerEnd"><span class="font-mono text-xs font-semibold text-emerald-600 dark:text-emerald-400">Aktuell {{ $memChart['current'] }}%</span></x-slot>
                        <svg viewBox="0 0 480 120" class="h-32 w-full overflow-visible" preserveAspectRatio="none">
                            <polygon points="{{ $memChart['area'] }}" fill="rgba(16, 185, 129, 0.16)" />
                            <polyline points="{{ $memChart['line'] }}" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="mt-2 flex justify-between text-[11px] font-mono text-gray-500">
                            <span>{{ $memChart['start'] }}</span>
                            <span>Min {{ $memChart['min'] }}% · Ø {{ $memChart['avg'] }}% · Max {{ $memChart['max'] }}%</span>
                            <span>{{ $memChart['end'] }}</span>
                        </div>
                    </x-filament::section>

                    {{-- Network RX/TX --}}
                    <x-filament::section compact>
                        <x-slot name="heading">{{ RivoLang::label('Netzwerk (RX / TX KB/s)', 'Network (RX / TX KB/s)') }}</x-slot>
                        <x-slot name="headerEnd">
                            <span class="font-mono text-xs">
                                <span class="text-emerald-600 dark:text-emerald-400">↓ {{ $netRxChart['current'] }} KB/s</span> ·
                                <span class="text-indigo-500">↑ {{ $netTxChart['current'] }} KB/s</span>
                            </span>
                        </x-slot>
                        <svg viewBox="0 0 480 120" class="h-32 w-full overflow-visible" preserveAspectRatio="none">
                            <polygon points="{{ $netRxChart['area'] }}" fill="rgba(16, 185, 129, 0.14)" />
                            <polyline points="{{ $netRxChart['line'] }}" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            <polyline points="{{ $netTxChart['line'] }}" fill="none" stroke="#6366f1" stroke-width="1.75" stroke-dasharray="4 2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="mt-2 flex justify-between text-[11px] font-mono text-gray-500">
                            <span>{{ $netRxChart['start'] }}</span>
                            <span>RX Max {{ $netRxChart['max'] }} · TX Max {{ $netTxChart['max'] }} KB/s</span>
                            <span>{{ $netRxChart['end'] }}</span>
                        </div>
                    </x-filament::section>

                    {{-- Disk I/O & Load --}}
                    <x-filament::section compact>
                        <x-slot name="heading">{{ RivoLang::label('Disk I/O (KB/s) & Systemlast', 'Disk I/O (KB/s) & Load') }}</x-slot>
                        <x-slot name="headerEnd">
                            <span class="font-mono text-xs text-amber-600 dark:text-amber-400">
                                R {{ $diskReadChart['current'] }} / W {{ $diskWriteChart['current'] }} KB/s · Load {{ $loadChart['current'] }}
                            </span>
                        </x-slot>
                        <svg viewBox="0 0 480 120" class="h-32 w-full overflow-visible" preserveAspectRatio="none">
                            <polygon points="{{ $diskWriteChart['area'] }}" fill="rgba(245, 158, 11, 0.15)" />
                            <polyline points="{{ $diskWriteChart['line'] }}" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            <polyline points="{{ $diskReadChart['line'] }}" fill="none" stroke="#8b5cf6" stroke-width="1.75" stroke-dasharray="4 2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="mt-2 flex justify-between text-[11px] font-mono text-gray-500">
                            <span>{{ $diskWriteChart['start'] }}</span>
                            <span>Write Max {{ $diskWriteChart['max'] }} · Read Max {{ $diskReadChart['max'] }} KB/s</span>
                            <span>{{ $diskWriteChart['end'] }}</span>
                        </div>
                    </x-filament::section>
                </div>
            @endif

            {{-- TAB 3: SYSTEMD SERVICES --}}
            @if ($activeTab === 'services')
                <x-filament::section>
                    <x-slot name="heading">
                        {{ RivoLang::label('Systemd-Dienste', 'Systemd Services') }}
                        @if ($selected) — {{ $selected['name'] }} @endif
                    </x-slot>
                    <x-slot name="headerEnd">
                        <div style="display: flex; gap: 0.4rem;">
                            <x-filament::badge color="success">{{ $runningCount }} {{ RivoLang::label('laufend', 'running') }}</x-filament::badge>
                            <x-filament::badge :color="$failedCount > 0 ? 'danger' : 'gray'">{{ $failedCount }} {{ RivoLang::label('fehlerhaft', 'failed') }}</x-filament::badge>
                        </div>
                    </x-slot>

                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1rem;">
                        <div style="min-width: 240px; flex: 1; max-width: 360px;">
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    type="search"
                                    wire:model.live.debounce.200ms="serviceSearch"
                                    placeholder="{{ RivoLang::label('Dienst suchen (z. B. nginx, php, mariadb)…', 'Search service (e.g. nginx, php, mariadb)…') }}"
                                />
                            </x-filament::input.wrapper>
                        </div>
                        <div style="display: flex; gap: 0.35rem;">
                            @foreach (['all' => RivoLang::label('Alle', 'All'), 'running' => RivoLang::label('Laufend', 'Running'), 'failed' => RivoLang::label('Fehlerhaft', 'Failed')] as $fk => $fl)
                                <x-filament::button size="xs" :color="$serviceFilter === $fk ? 'primary' : 'gray'" wire:click="$set('serviceFilter', '{{ $fk }}')">
                                    {{ $fl }}
                                </x-filament::button>
                            @endforeach
                        </div>
                    </div>

                    <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs uppercase text-gray-500 border-b border-gray-200 dark:border-gray-800 sticky top-0 bg-white dark:bg-gray-900">
                                <tr>
                                    <th class="py-2 pr-4">{{ RivoLang::label('Dienst', 'Service') }}</th>
                                    <th class="py-2 pr-4">Status</th>
                                    <th class="py-2 pr-4">CPU</th>
                                    <th class="py-2 pr-4">RAM</th>
                                    <th class="py-2">RAM Peak</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                @forelse ($filteredServices as $svc)
                                    <tr>
                                        <td class="py-2 pr-4 font-mono text-xs font-medium text-gray-900 dark:text-white">{{ $svc['name'] }}</td>
                                        <td class="py-2 pr-4">
                                            <x-filament::badge :color="$svc['is_failed'] ? 'danger' : ($svc['sub'] === 'running' ? 'success' : 'gray')" size="sm">
                                                {{ $svc['state'] }} ({{ $svc['sub'] }})
                                            </x-filament::badge>
                                        </td>
                                        <td class="py-2 pr-4 font-mono text-xs">{{ number_format($svc['cpu'], 2, ',', '.') }}%</td>
                                        <td class="py-2 pr-4 font-mono text-xs">{{ number_format($svc['mem_mb'], 1, ',', '.') }} MB</td>
                                        <td class="py-2 font-mono text-xs text-gray-500">{{ number_format($svc['mem_peak_mb'], 1, ',', '.') }} MB</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-gray-500">
                                            {{ RivoLang::label('Keine Dienste für diese Filterauswahl gefunden.', 'No services match this filter.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB 4: ALERTS & ADD NODES --}}
            @if ($activeTab === 'alerts')
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1rem;">
                    {{-- Left: Alert Rules --}}
                    <x-filament::section>
                        <x-slot name="heading">{{ RivoLang::label('Alarm-Regeln', 'Alert Rules') }} @if($selected) — {{ $selected['name'] }} @endif</x-slot>
                        <div class="space-y-4">
                            <div style="display: grid; grid-template-columns: 1.3fr 1fr 1fr; gap: 0.5rem;">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">{{ RivoLang::label('Metrik', 'Metric') }}</label>
                                    <x-filament::input.wrapper>
                                        <x-filament::input.select wire:model="newAlertMetric">
                                            <option value="CPU">CPU (%)</option>
                                            <option value="Memory">{{ RivoLang::label('Arbeitsspeicher (%)', 'Memory (%)') }}</option>
                                            <option value="Disk">{{ RivoLang::label('Festplatte (%)', 'Disk (%)') }}</option>
                                            <option value="Status">{{ RivoLang::label('Offline-Status', 'Status (Down)') }}</option>
                                            <option value="Bandwidth">{{ RivoLang::label('Netzwerk (MB/s)', 'Bandwidth (MB/s)') }}</option>
                                            <option value="LoadAvg5">Load Avg (5m)</option>
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">{{ RivoLang::label('Schwellwert', 'Threshold') }}</label>
                                    <x-filament::input.wrapper>
                                        <x-filament::input type="number" wire:model="newAlertValue" min="1" max="1000" />
                                    </x-filament::input.wrapper>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">{{ RivoLang::label('Dauer (Min)', 'Duration (m)') }}</label>
                                    <x-filament::input.wrapper>
                                        <x-filament::input type="number" wire:model="newAlertMin" min="1" max="60" />
                                    </x-filament::input.wrapper>
                                </div>
                            </div>

                            <x-filament::button type="button" size="sm" wire:click="addAlert" icon="heroicon-o-plus">
                                {{ RivoLang::label('Alarm-Regel hinzufügen', 'Add Alert Rule') }}
                            </x-filament::button>

                            <div class="pt-2 border-t border-gray-200 dark:border-gray-800 space-y-2">
                                @forelse ($alerts as $al)
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;" class="rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 text-xs">
                                        <div>
                                            <span class="font-semibold">{{ $al['name'] }}</span>
                                            <span class="text-gray-500">≥ {{ $al['value'] }} ({{ $al['min'] }} min)</span>
                                            @if ($al['triggered'])
                                                <x-filament::badge color="danger" size="sm">{{ RivoLang::label('Ausgelöst', 'Triggered') }}</x-filament::badge>
                                            @endif
                                        </div>
                                        <x-filament::button size="xs" color="danger" wire:click="removeAlert('{{ $al['id'] }}')" icon="heroicon-o-trash">
                                            {{ RivoLang::label('Löschen', 'Delete') }}
                                        </x-filament::button>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-500">{{ RivoLang::label('Noch keine Alarm-Regeln für diesen Server konfiguriert.', 'No alert rules configured for this server yet.') }}</p>
                                @endforelse
                            </div>
                        </div>
                    </x-filament::section>

                    {{-- Right: Add External Server + 1-Click Agent Install --}}
                    <x-filament::section>
                        <x-slot name="heading">{{ RivoLang::label('Neuen Server einbinden', 'Add Monitored Server') }}</x-slot>
                        <div class="space-y-4">
                            <div style="display: grid; grid-template-columns: 1.2fr 1.2fr 0.7fr; gap: 0.5rem;">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">{{ RivoLang::label('Anzeigename', 'Display Name') }}</label>
                                    <x-filament::input.wrapper>
                                        <x-filament::input type="text" wire:model="newNodeName" placeholder="proxmox.goover.dev" />
                                    </x-filament::input.wrapper>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Host / IP</label>
                                    <x-filament::input.wrapper>
                                        <x-filament::input type="text" wire:model="newNodeHost" placeholder="135.125.189.64" />
                                    </x-filament::input.wrapper>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Port</label>
                                    <x-filament::input.wrapper>
                                        <x-filament::input type="number" wire:model="newNodePort" min="1" max="65535" />
                                    </x-filament::input.wrapper>
                                </div>
                            </div>

                            <x-filament::button type="button" size="sm" wire:click="addNode" icon="heroicon-o-server-stack">
                                {{ RivoLang::label('Server registrieren', 'Register Server') }}
                            </x-filament::button>

                            <div class="pt-3 border-t border-gray-200 dark:border-gray-800" x-data="{ copied: false }">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.4rem;">
                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">
                                        {{ RivoLang::label('1-Klick Agent-Installation (Ziel-Server)', '1-Click Agent Install (Target Server)') }}
                                    </span>
                                    <x-filament::button
                                        type="button"
                                        size="xs"
                                        color="gray"
                                        x-on:click="navigator.clipboard.writeText($refs.agentCmd.value); copied = true; setTimeout(() => copied = false, 2000)"
                                        icon="heroicon-o-clipboard-document"
                                    >
                                        <span x-show="!copied">{{ RivoLang::label('Kopieren', 'Copy') }}</span>
                                        <span x-show="copied" x-cloak>{{ RivoLang::label('Kopiert!', 'Copied!') }}</span>
                                    </x-filament::button>
                                </div>
                                <textarea
                                    x-ref="agentCmd"
                                    readonly
                                    rows="3"
                                    class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 p-2.5 font-mono text-[11px] text-gray-800 dark:text-gray-200"
                                >{{ $this->agentInstallCommand }}</textarea>
                            </div>
                        </div>
                    </x-filament::section>
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>
