<div class="space-y-4">
    <style>
        .rivo-dep-box {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 14px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-dep-box {
            background: rgba(15, 23, 42, 0.4);
        }
    </style>

    <div class="rivo-dep-box space-y-3">
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;">
            <div>
                <h3 class="text-sm font-semibold">Deployment-Historie &amp; 1-Klick-Rollback</h3>
                <p class="text-xs text-gray-500">Jeder Deploy speichert einen Snapshot der <code>compose.yaml</code>, sodass du jederzeit auf einen früheren Stand zurückrollen kannst.</p>
            </div>
            <div style="display:flex;gap:8px;">
                <x-filament::button size="sm" color="info" wire:click="triggerDeploy('pull_update')">
                    Images aktualisieren (Pull)
                </x-filament::button>
                <x-filament::button size="sm" color="primary" wire:click="triggerDeploy('redeploy')">
                    Jetzt neu deployen
                </x-filament::button>
            </div>
        </div>

        @if (empty($deployments))
            <p class="text-xs text-gray-500">Noch keine Deployments protokolliert. Klicke oben auf „Jetzt neu deployen“, um das erste Deployment inkl. Snapshot anzulegen.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th class="py-2 pr-3">#</th>
                            <th class="py-2 pr-3">Trigger</th>
                            <th class="py-2 pr-3">Benutzer</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3">Zeitpunkt</th>
                            <th class="py-2 text-right">Aktion</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($deployments as $d)
                            @php
                                $color = match ($d['status']) {
                                    'success', 'ok', 'completed' => 'success',
                                    'failed', 'error' => 'danger',
                                    default => 'warning',
                                };
                            @endphp
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pr-3 font-mono">#{{ $d['id'] }}</td>
                                <td class="py-2 pr-3 font-semibold">{{ $d['trigger_type'] }}</td>
                                <td class="py-2 pr-3">{{ $d['triggered_by'] }}</td>
                                <td class="py-2 pr-3">
                                    <x-filament::badge :color="$color" size="sm">{{ $d['status'] }}</x-filament::badge>
                                </td>
                                <td class="py-2 pr-3 text-gray-500">{{ $d['created_at'] }}</td>
                                <td class="py-2 text-right">
                                    @if ($d['has_snapshot'])
                                        <x-filament::button size="xs" color="warning" wire:click="rollbackTo({{ $d['id'] }})">
                                            Rollback
                                        </x-filament::button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
