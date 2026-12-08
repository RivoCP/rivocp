<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                Website-Backups &amp; 1-Klick-Restore
            </h4>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Erstelle jederzeit ein Sofort-Backup von <strong>{{ $record->domain }}</strong> oder stelle einen vorhandenen Snapshot wieder her.
            </p>
        </div>

        <x-filament::button type="button" size="sm" wire:click="triggerBackup" icon="heroicon-o-archive-box-arrow-down">
            Sofort-Backup erstellen
        </x-filament::button>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-gray-500 border-b border-gray-200 dark:border-white/10">
                <tr>
                    <th class="py-2.5 px-3">Datum</th>
                    <th class="py-2.5 px-3">Typ</th>
                    <th class="py-2.5 px-3">Datei</th>
                    <th class="py-2.5 px-3">Größe</th>
                    <th class="py-2.5 px-3 text-right">Aktion</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                @forelse ($backups as $b)
                    <tr>
                        <td class="py-2.5 px-3 font-mono text-xs">
                            {{ $b->tstamp ? date('Y-m-d H:i', (int) $b->tstamp) : '—' }}
                        </td>
                        <td class="py-2.5 px-3">
                            <x-filament::badge color="info">{{ strtoupper((string) ($b->backup_type ?? 'web')) }}</x-filament::badge>
                        </td>
                        <td class="py-2.5 px-3 font-mono text-xs">{{ $b->filename ?? '—' }}</td>
                        <td class="py-2.5 px-3 text-xs text-gray-500">
                            {{ isset($b->filesize) && (int) $b->filesize > 0 ? number_format(((int) $b->filesize) / 1048576, 1) . ' MB' : '—' }}
                        </td>
                        <td class="py-2.5 px-3 text-right">
                            <x-filament::button
                                type="button"
                                size="xs"
                                color="warning"
                                wire:click="restoreBackup({{ (int) $b->backup_id }})"
                                icon="heroicon-o-arrow-uturn-left"
                            >
                                Wiederherstellen
                            </x-filament::button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center text-xs text-gray-500">
                            Noch keine Backups für {{ $record->domain }} vorhanden — klicke oben auf „Sofort-Backup erstellen“.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
