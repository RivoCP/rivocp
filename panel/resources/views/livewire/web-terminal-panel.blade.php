<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5">
            <x-filament::badge :color="$scope === 'website' ? 'info' : 'warning'">
                {{ $scope === 'website' ? 'Benutzer-Sandbox: ' . $cwd : 'Admin-Konsole: ' . $cwd }}
            </x-filament::badge>
            @foreach($quickCommands as $qc)
                <x-filament::button size="xs" color="gray" outlined wire:click="runQuickCommand('{{ addslashes($qc) }}')">
                    {{ $qc }}
                </x-filament::button>
            @endforeach
        </div>
        @if(count($history) > 0)
            <x-filament::button size="xs" color="gray" outlined wire:click="clearHistory">
                Verlauf leeren
            </x-filament::button>
        @endif
    </div>

    <div class="rounded-xl border border-gray-800 bg-gray-950 p-4 font-mono text-xs text-gray-100 space-y-3 min-h-[240px] max-h-[420px] overflow-y-auto">
        @forelse($history as $entry)
            <div class="space-y-1">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-emerald-400">$ {{ $entry['cmd'] }}</span>
                    <span class="{{ $entry['exit_code'] === 0 ? 'text-gray-500' : 'text-red-400' }}">
                        exit {{ $entry['exit_code'] }} · {{ $entry['time'] }}
                    </span>
                </div>
                <pre class="whitespace-pre-wrap break-words text-[11px] leading-relaxed text-gray-300">{{ $entry['output'] }}</pre>
            </div>
        @empty
            <div class="text-gray-500 text-[11px]">
                Bereit. Gib unten einen Befehl ein oder nutze einen der Schnellbefehle oben. Alle Befehle werden im Audit-Log protokolliert (15s Timeout).
            </div>
        @endforelse
    </div>

    <form wire:submit.prevent="executeCommand" class="flex items-center gap-2">
        <input
            type="text"
            wire:model="commandInput"
            placeholder="{{ $scope === 'website' ? 'Befehl im Website-Verzeichnis ausführen (z. B. ls -la, php artisan --version)...' : 'Server-Befehl ausführen (z. B. df -h, systemctl status rivocpd)...' }}"
            class="flex-1 rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-2 font-mono text-xs"
            autocomplete="off"
        />
        <x-filament::button type="submit" size="sm" icon="heroicon-m-play">
            Ausführen
        </x-filament::button>
    </form>
</div>
