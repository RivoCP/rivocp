<div class="space-y-4">
    <style>
        .rivo-cron-box {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 14px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-cron-box {
            background: rgba(15, 23, 42, 0.4);
        }
        .rivo-cron-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 10px;
        }
    </style>

    <div class="rivo-cron-box space-y-3">
        <div>
            <h3 class="text-sm font-semibold">Neue geplante Container-Aufgabe (Cronjob)</h3>
            <p class="text-xs text-gray-500">Führt wiederkehrende Wartungsbefehle per Cron-Ausdruck direkt im gewählten Service-Container aus.</p>
        </div>

        <div class="rivo-cron-grid">
            <div>
                <label class="block text-xs font-medium mb-1">Bezeichnung</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="name" placeholder="Laravel Scheduler / Cache-Cleanup" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Service-Container</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="service_name">
                        @foreach ($services ?: ['app'] as $svc)
                            <option value="{{ $svc }}">{{ $svc }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Cron-Zeitplan</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="schedule" placeholder="0 3 * * *" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Befehl im Container</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="command" placeholder="php artisan schedule:run" />
                </x-filament::input.wrapper>
            </div>
        </div>

        <x-filament::button size="sm" color="primary" wire:click="addJob">
            Container-Cronjob hinzufügen
        </x-filament::button>
    </div>

    <div class="rivo-cron-box">
        <h3 class="text-sm font-semibold mb-2">Aktive Container-Cronjobs ({{ count($jobs) }})</h3>
        @if (empty($jobs))
            <p class="text-xs text-gray-500">Noch keine Container-Cronjobs für diesen Stack eingerichtet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th class="py-2 pr-3">Name</th>
                            <th class="py-2 pr-3">Service</th>
                            <th class="py-2 pr-3">Zeitplan</th>
                            <th class="py-2 pr-3">Befehl</th>
                            <th class="py-2 text-right">Aktion</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jobs as $j)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pr-3 font-semibold">{{ $j['name'] }}</td>
                                <td class="py-2 pr-3"><x-filament::badge color="info" size="sm">{{ $j['service_name'] }}</x-filament::badge></td>
                                <td class="py-2 pr-3 font-mono">{{ $j['schedule'] }}</td>
                                <td class="py-2 pr-3 font-mono text-gray-500">{{ $j['command'] }}</td>
                                <td class="py-2 text-right">
                                    <x-filament::button size="xs" color="danger" wire:click="deleteJob({{ $j['id'] }})">
                                        Löschen
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
