<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-filament::tabs>
            <x-filament::tabs.item :active="$viewTab === 'ports'" wire:click="$set('viewTab', 'ports')" icon="heroicon-o-signal" :badge="count($ports)">
                Offene Ports (ss)
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$viewTab === 'processes'" wire:click="$set('viewTab', 'processes')" icon="heroicon-o-cpu-chip" :badge="count($processes)">
                Laufende Prozesse (Top CPU)
            </x-filament::tabs.item>
        </x-filament::tabs>

        <div class="flex items-center gap-2">
            @if($warningsCount > 0)
                <x-filament::badge color="danger">{{ $warningsCount }} interne Ports öffentlich gebunden</x-filament::badge>
            @endif
            <input type="search" wire:model.live.debounce.250ms="search" placeholder="Port, Prozess oder User suchen..." class="w-56 rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 text-xs" />
        </div>
    </div>

    @if($viewTab === 'ports')
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4">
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
                                    <x-filament::badge color="danger">Öffentlich (Prüfen!)</x-filament::badge>
                                @elseif($p['scope'] === 'loopback')
                                    <x-filament::badge color="success">Nur lokal (127.0.0.1)</x-filament::badge>
                                @else
                                    <x-filament::badge color="info">Öffentlich</x-filament::badge>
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
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4">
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
                            <td class="py-1.5 font-mono text-[11px] text-gray-600 dark:text-gray-400 truncate max-w-md">{{ $proc['args'] }}</td>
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
