<div class="space-y-4">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
            <x-filament::button
                size="sm"
                :color="$viewTab === 'ports' ? 'primary' : 'gray'"
                :outlined="$viewTab !== 'ports'"
                icon="heroicon-o-signal"
                wire:click="$set('viewTab', 'ports')"
            >
                Offene Ports (ss) ({{ count($ports) }})
            </x-filament::button>
            <x-filament::button
                size="sm"
                :color="$viewTab === 'processes' ? 'primary' : 'gray'"
                :outlined="$viewTab !== 'processes'"
                icon="heroicon-o-cpu-chip"
                wire:click="$set('viewTab', 'processes')"
            >
                Laufende Prozesse (Top CPU) ({{ count($processes) }})
            </x-filament::button>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            @if($warningsCount > 0)
                <x-filament::badge color="danger">{{ $warningsCount }} interne Ports öffentlich gebunden</x-filament::badge>
            @endif
            <div style="min-width:220px;">
                <x-filament::input.wrapper>
                    <x-filament::input type="search" wire:model.live.debounce.250ms="search" placeholder="Port, Prozess oder User suchen..." />
                </x-filament::input.wrapper>
            </div>
        </div>
    </div>

    @if($viewTab === 'ports')
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                        <th class="pb-2 font-medium">Port</th>
                        <th class="pb-2 font-medium">Protokoll</th>
                        <th class="pb-2 font-medium">Bind-Adresse</th>
                        <th class="pb-2 font-medium">Prozess</th>
                        <th class="pb-2 font-medium">Sichtbarkeit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse($ports as $p)
                        <tr>
                            <td class="py-2 font-mono font-semibold text-gray-900 dark:text-white">{{ $p['port'] }}</td>
                            <td class="py-2 font-mono text-gray-500">{{ $p['proto'] }}</td>
                            <td class="py-2 font-mono text-gray-700 dark:text-gray-300">{{ $p['bind'] }}</td>
                            <td class="py-2 font-mono text-gray-700 dark:text-gray-200">{{ $p['process'] }}</td>
                            <td class="py-2">
                                @if($p['warning'])
                                    <x-filament::badge size="sm" color="danger">Öffentlich (Prüfen!)</x-filament::badge>
                                @elseif($p['scope'] === 'loopback')
                                    <x-filament::badge size="sm" color="success">Nur lokal (127.0.0.1)</x-filament::badge>
                                @else
                                    <x-filament::badge size="sm" color="info">Öffentlich</x-filament::badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-gray-500">Keine offenen Ports gefunden.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                        <th class="pb-2 font-medium">PID</th>
                        <th class="pb-2 font-medium">User</th>
                        <th class="pb-2 font-medium">CPU %</th>
                        <th class="pb-2 font-medium">RAM %</th>
                        <th class="pb-2 font-medium">Befehl</th>
                        <th class="pb-2 font-medium text-right">Aktion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse($processes as $proc)
                        <tr>
                            <td class="py-1.5 font-mono text-gray-500">{{ $proc['pid'] }}</td>
                            <td class="py-1.5 font-mono text-gray-700 dark:text-gray-300">{{ $proc['user'] }}</td>
                            <td class="py-1.5 font-mono font-semibold text-gray-900 dark:text-white">{{ $proc['cpu'] }}%</td>
                            <td class="py-1.5 font-mono text-gray-700 dark:text-gray-300">{{ $proc['mem'] }}%</td>
                            <td class="py-1.5 font-mono text-gray-600 dark:text-gray-400 truncate max-w-md" style="font-size:11px;">{{ $proc['args'] }}</td>
                            <td class="py-1.5 text-right">
                                @if($proc['pid'] > 1 && $proc['comm'] !== 'systemd' && $proc['comm'] !== 'rivocpd')
                                    <x-filament::button size="xs" color="danger" outlined wire:click="killProcess({{ $proc['pid'] }})" wire:confirm="Prozess PID {{ $proc['pid'] }} ({{ $proc['comm'] }}) beenden?">
                                        Beenden
                                    </x-filament::button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-gray-500">Keine Prozesse verfügbar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
