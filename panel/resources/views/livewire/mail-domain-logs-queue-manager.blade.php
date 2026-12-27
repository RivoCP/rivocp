<div class="space-y-4" wire:poll.15s="refreshAll">
    <style>
        .rivo-mlog-box {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 14px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-mlog-box {
            background: rgba(15, 23, 42, 0.4);
        }
        .rivo-mlog-list {
            max-height: 360px;
            overflow-y: auto;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11.5px;
            line-height: 1.5;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .rivo-mlog-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 6px 8px;
            border-radius: 8px;
            background: rgba(148, 163, 184, 0.08);
            word-break: break-all;
        }
    </style>

    <div class="rivo-mlog-box">
        <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <div>
                <h3 class="text-sm font-semibold">Live Mail-Log ({{ $record->domain }})</h3>
                <p class="text-xs text-gray-500">Zeigt die letzten 80 Zustell-Ereignisse aus <code>/var/log/mail.log</code> bzw. <code>journald</code> (Postfix / Dovecot / Rspamd) für diese Domain.</p>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Filtern (Adresse, Status...)"
                    />
                </x-filament::input.wrapper>
                <x-filament::button size="sm" color="gray" wire:click="refreshAll">
                    Aktualisieren
                </x-filament::button>
            </div>
        </div>

        @if (empty($logEntries))
            <p class="text-xs text-gray-500">Keine passenden Einträge in <code>/var/log/mail.log</code> gefunden (oder Log nicht lokal lesbar).</p>
        @else
            <div class="rivo-mlog-list">
                @foreach ($logEntries as $entry)
                    @php
                        $badgeColor = match ($entry['status']) {
                            'sent' => 'success',
                            'deferred' => 'warning',
                            'rejected', 'spam' => 'danger',
                            default => 'gray',
                        };
                        $badgeLabel = match ($entry['status']) {
                            'sent' => 'Zugestellt',
                            'deferred' => 'Deferred',
                            'rejected' => 'Abgewiesen',
                            'spam' => 'Spam',
                            default => 'Info',
                        };
                    @endphp
                    <div class="rivo-mlog-row">
                        <x-filament::badge :color="$badgeColor" size="sm">{{ $badgeLabel }}</x-filament::badge>
                        <span>{{ $entry['line'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if ($isAdmin)
        <div class="rivo-mlog-box">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                <div>
                    <h3 class="text-sm font-semibold">Postfix-Warteschlange ({{ count($queueItems) }})</h3>
                    <p class="text-xs text-gray-500">Aktuell wartende oder verzögerte E-Mails auf dem Mail-Server (Admin-only).</p>
                </div>
                <x-filament::button size="sm" color="primary" wire:click="flushQueue">
                    Queue jetzt zustellen (Flush)
                </x-filament::button>
            </div>

            @if (empty($queueItems))
                <x-filament::badge color="success">Warteschlange ist leer — alle E-Mails zugestellt</x-filament::badge>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10">
                                <th class="py-2 pr-3">Queue-ID</th>
                                <th class="py-2 pr-3">Absender</th>
                                <th class="py-2 pr-3">Empfänger</th>
                                <th class="py-2 pr-3">Grund</th>
                                <th class="py-2 text-right">Aktion</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($queueItems as $item)
                                <tr class="border-b border-gray-100 dark:border-white/5">
                                    <td class="py-2 pr-3 font-mono">{{ $item['queue_id'] }}</td>
                                    <td class="py-2 pr-3">{{ $item['sender'] }}</td>
                                    <td class="py-2 pr-3">{{ $item['recipients'] }}</td>
                                    <td class="py-2 pr-3 text-gray-500">{{ \Illuminate\Support\Str::limit($item['reason'], 60) }}</td>
                                    <td class="py-2 text-right">
                                        <x-filament::button size="xs" color="danger" wire:click="deleteQueueItem('{{ $item['queue_id'] }}')">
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
    @endif
</div>
