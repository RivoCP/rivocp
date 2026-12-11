<div wire:poll.5s style="position:relative;">
    @if ($stats['visible'])
        @php
            $total = (int) $stats['total'];
            $failed = (int) ($stats['failed'] ?? 0);
            $isBusy = $total > 0;
            $tooltip = $isBusy
                ? "{$total} offene(r) Auftrag/Aufträge in der Queue (Datalog: {$stats['datalog']} · Hintergrund: {$stats['async']}) — klicken für Live-Status"
                : '0 offene Aufträge — Go-Daemon rivocpd ist synchron (klicken für letzte Jobs)';
        @endphp
        <button
            type="button"
            wire:click="toggleDrawer"
            title="{{ $tooltip }}"
            style="display:inline-flex;align-items:center;gap:6px;background:transparent;border:none;padding:0;cursor:pointer;margin-right:4px;"
        >
            @if ($isBusy)
                <span style="display:inline-flex;align-items:center;gap:5px;padding:3px 9px 3px 7px;border-radius:9999px;background:rgba(245,158,11,0.16);border:1px solid rgba(245,158,11,0.4);color:#d97706;font-size:12px;font-weight:700;line-height:1;">
                    <i class="fa-solid fa-arrows-rotate fa-spin" style="font-size:11px;"></i>
                    <span style="display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;border-radius:9999px;background:#f59e0b;color:#ffffff;font-size:11px;font-weight:700;">
                        {{ $total }}
                    </span>
                </span>
            @elseif ($failed > 0)
                <span style="display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:28px;padding:0 6px;border-radius:9999px;background:rgba(239,68,68,0.14);border:1px solid rgba(239,68,68,0.35);color:#dc2626;font-size:12px;font-weight:700;line-height:1;">
                    !
                </span>
            @else
                <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:9999px;background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.28);color:#059669;font-size:12px;font-weight:700;line-height:1;">
                    0
                </span>
            @endif
        </button>

        @if ($drawerOpen)
            <div
                wire:click="toggleDrawer"
                style="position:fixed;inset:0;z-index:49;background:transparent;"
            ></div>
            <div
                class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 shadow-xl"
                style="position:fixed;top:58px;right:18px;z-index:50;width:420px;max-width:calc(100vw - 24px);border-radius:12px;overflow:hidden;"
            >
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 14px;border-bottom:1px solid rgba(148,163,184,0.2);">
                    <div>
                        <div class="text-xs font-semibold text-gray-900 dark:text-white">Agent-Aufträge (rivocpd)</div>
                        <div style="font-size:11px;" class="text-gray-500">
                            Offen: {{ $total }} (Datalog: {{ $stats['datalog'] }} · Async: {{ $stats['async'] }})
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <x-filament::button tag="a" href="/admin/sys-datalogs" size="xs" color="gray" outlined>
                            Alle Logs
                        </x-filament::button>
                        <x-filament::button size="xs" color="gray" outlined wire:click="toggleDrawer">
                            ✕
                        </x-filament::button>
                    </div>
                </div>

                <div style="max-height:360px;overflow-y:auto;padding:8px 12px;" class="space-y-1.5">
                    @forelse ($recentJobs as $job)
                        @php
                            $badgeColor = match ($job['status']) {
                                'done' => 'success',
                                'failed' => 'danger',
                                'running' => 'info',
                                default => 'warning',
                            };
                            $badgeLabel = match ($job['status']) {
                                'done' => 'Fertig',
                                'failed' => 'Fehler',
                                'running' => 'Läuft',
                                default => 'Wartend',
                            };
                        @endphp
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;border:1px solid rgba(148,163,184,0.16);" class="text-xs">
                            <div style="min-width:0;">
                                <div class="font-semibold text-gray-900 dark:text-white truncate">{{ $job['title'] }}</div>
                                <div style="font-size:11px;margin-top:2px;" class="font-mono text-gray-500 truncate">{{ $job['detail'] }}</div>
                            </div>
                            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:2px;flex-shrink:0;">
                                <x-filament::badge size="sm" :color="$badgeColor">{{ $badgeLabel }}</x-filament::badge>
                                <span style="font-size:10px;" class="font-mono text-gray-400">{{ $job['time'] }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-xs text-gray-500">
                            Noch keine aktuellen Agent-Aufträge vorhanden.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif
    @endif
</div>
