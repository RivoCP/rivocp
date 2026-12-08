<div class="space-y-4">
    <style>
        .rivo-dk-box {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 14px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-dk-box {
            background: rgba(15, 23, 42, 0.4);
        }
        .rivo-dk-log {
            max-height: 340px;
            overflow: auto;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11.5px;
            line-height: 1.5;
            white-space: pre-wrap;
            word-break: break-all;
        }
    </style>

    <div class="rivo-dk-box space-y-3">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <div>
                <h3 class="text-sm font-semibold">Services &amp; Container ({{ count($containers) > 0 ? count($containers) : count($services) }})</h3>
                <p class="text-xs text-gray-500">Live-Status aller Container im Stack <code>{{ $record->stack_name }}</code>.</p>
            </div>
            <x-filament::button size="sm" color="gray" wire:click="refreshAll">
                Aktualisieren
            </x-filament::button>
        </div>

        @if (! empty($containers))
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th class="py-2 pr-3">Service</th>
                            <th class="py-2 pr-3">Container</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aktion</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($containers as $c)
                            @php
                                $stColor = match (strtolower($c['state'])) {
                                    'running' => 'success',
                                    'restarting', 'created' => 'warning',
                                    default => 'danger',
                                };
                            @endphp
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pr-3 font-semibold">{{ $c['service'] ?: '—' }}</td>
                                <td class="py-2 pr-3 font-mono text-gray-500">{{ $c['name'] }}</td>
                                <td class="py-2 pr-3">
                                    <x-filament::badge :color="$stColor" size="sm">{{ $c['status'] ?: $c['state'] }}</x-filament::badge>
                                </td>
                                <td class="py-2 text-right">
                                    <x-filament::button size="xs" color="gray" wire:click="restartService('{{ $c['service'] }}')">
                                        Neustart
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                @foreach ($services as $svc)
                    <x-filament::badge color="gray">{{ $svc }} (wartet auf Deployment)</x-filament::badge>
                @endforeach
                @if (empty($services))
                    <span class="text-xs text-gray-500">Noch keine laufenden Container erkannt.</span>
                @endif
            </div>
        @endif
    </div>

    <div class="rivo-dk-box space-y-3">
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;">
            <h3 class="text-sm font-semibold">Live Container-Logs</h3>
            <div style="display:flex;gap:8px;align-items:center;">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="selectedService">
                        <option value="">Alle Services</option>
                        @foreach ($services as $svc)
                            <option value="{{ $svc }}">{{ $svc }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::input.wrapper>
                    <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="Logs filtern..." />
                </x-filament::input.wrapper>
            </div>
        </div>
        <div class="rivo-dk-log">{{ trim($logs) !== '' ? $logs : 'Keine Log-Ausgaben vorhanden (Stack noch nicht gestartet oder Docker nicht lokal aktiv).' }}</div>
    </div>

    <div class="rivo-dk-box space-y-2">
        <h3 class="text-sm font-semibold">Einmal-Befehl im Container ausführen (Exec)</h3>
        <p class="text-xs text-gray-500">Führt einen einzelnen Wartungsbefehl sicher über <code>rivocpd</code> im gewählten Service aus (z. B. <code>php artisan migrate --force</code>).</p>
        <div style="display:grid;grid-template-columns:180px 1fr auto;gap:8px;align-items:center;">
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model="execService">
                    @foreach ($services ?: ['app'] as $svc)
                        <option value="{{ $svc }}">{{ $svc }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
            <x-filament::input.wrapper>
                <x-filament::input type="text" wire:model="execCommand" placeholder="z. B. ls -la /app" />
            </x-filament::input.wrapper>
            <x-filament::button size="sm" color="primary" wire:click="runContainerCommand">
                Ausführen
            </x-filament::button>
        </div>
    </div>
</div>
