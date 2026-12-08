<div class="space-y-4">
    <style>
        .rivo-ntf-box {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 14px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-ntf-box { background: rgba(15, 23, 42, 0.4); }
        .rivo-ntf-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 10px;
        }
    </style>

    <div class="rivo-ntf-box space-y-3">
        <div>
            <h3 class="text-sm font-semibold">Neuer Benachrichtigungs- &amp; Alert-Kanal</h3>
            <p class="text-xs text-gray-500">Alarmiert automatisch bei ablaufenden SSL-Zertifikaten (&lt;14 Tage), hohem Speicherverbrauch (&gt;85 %), fehlgeschlagenen Backups, Deployments oder Security-Audits.</p>
        </div>

        <div class="rivo-ntf-grid">
            <div>
                <label class="block text-xs font-medium mb-1">Kanal-Name</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="name" placeholder="Admin-Alerts / Ops-Channel" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Typ</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="driver">
                        <option value="webhook">HTTPS Webhook (JSON)</option>
                        <option value="discord">Discord Webhook</option>
                        <option value="telegram">Telegram Bot Webhook</option>
                        <option value="gotify">Gotify Push</option>
                        <option value="email">E-Mail</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">{{ $driver === 'email' ? 'E-Mail-Adresse' : 'HTTPS Webhook-URL (verschlüsselt)' }}</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="target" placeholder="{{ $driver === 'email' ? 'admin@example.com' : 'https://...' }}" />
                </x-filament::input.wrapper>
            </div>
        </div>

        <x-filament::button size="sm" color="primary" wire:click="addChannel">
            Alert-Kanal hinzufügen
        </x-filament::button>
    </div>

    <div class="rivo-ntf-box">
        <h3 class="text-sm font-semibold mb-2">Aktive Alert-Kanäle ({{ count($channels) }})</h3>
        @if (empty($channels))
            <p class="text-xs text-gray-500">Noch keine Benachrichtigungskanäle konfiguriert.</p>
        @else
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="py-2 pr-3">Name</th>
                        <th class="py-2 pr-3">Typ</th>
                        <th class="py-2 pr-3">Zuletzt gesendet</th>
                        <th class="py-2 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($channels as $c)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 pr-3 font-semibold">{{ $c['name'] }}</td>
                            <td class="py-2 pr-3"><x-filament::badge color="info" size="sm">{{ strtoupper($c['driver']) }}</x-filament::badge></td>
                            <td class="py-2 pr-3 text-gray-500">{{ $c['last_sent_at'] }}</td>
                            <td class="py-2 text-right" style="display:flex;gap:6px;justify-content:flex-end;">
                                <x-filament::button size="xs" color="gray" wire:click="sendTest({{ $c['id'] }})">Test senden</x-filament::button>
                                <x-filament::button size="xs" color="danger" wire:click="deleteChannel({{ $c['id'] }})">Löschen</x-filament::button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
