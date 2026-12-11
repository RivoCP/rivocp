<div class="space-y-5">
    {{-- Recurring Backup Schedules --}}
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-3">
        <div class="text-xs font-semibold text-gray-900 dark:text-white">Neuen Backup-Zeitplan anlegen</div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Bezeichnung</label>
                <input type="text" wire:model="name" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Intervall</label>
                <select wire:model="frequency" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-2.5 py-1.5 text-xs">
                    <option value="daily">Täglich</option>
                    <option value="weekly">Wöchentlich (Sonntags)</option>
                    <option value="monthly">Monatlich (1. des Monats)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Uhrzeit (Stunde 0–23)</label>
                <input type="number" min="0" max="23" wire:model="runHour" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Aufbewahrung (Tage)</label>
                <input type="number" min="1" max="365" wire:model="retentionDays" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <div class="flex flex-wrap items-center gap-4 text-xs text-gray-700 dark:text-gray-300">
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" wire:model="includeFiles" class="rounded" /> Website-Dateien</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" wire:model="includeDatabases" class="rounded" /> Datenbanken</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" wire:model="includeMail" class="rounded" /> E-Mail-Postfächer</label>
            </div>
            <x-filament::button size="sm" color="success" wire:click="createSchedule">
                Zeitplan speichern
            </x-filament::button>
        </div>

        @if($schedules->isNotEmpty())
            <div class="space-y-2 pt-3 border-t border-gray-100 dark:border-white/5">
                @foreach($schedules as $s)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 dark:border-white/10 p-2.5 text-xs">
                        <div>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $s->name }}</span>
                            <span class="text-gray-500 ml-2">{{ ucfirst($s->frequency) }} um {{ str_pad((string) $s->run_hour, 2, '0', STR_PAD_LEFT) }}:00 · {{ $s->retention_days }} Tage Retention</span>
                        </div>
                        <x-filament::button size="xs" color="danger" outlined wire:click="deleteSchedule({{ $s->id }})" wire:confirm="Zeitplan löschen?">Entfernen</x-filament::button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Selective 1-Click Restore --}}
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-3">
        <div class="text-xs font-semibold text-gray-900 dark:text-white">Selektiver 1-Klick-Restore</div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4 items-end">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Archiv-Pfad (unter /var/backup/)</label>
                <input type="text" wire:model="restoreArchivePath" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Umfang</label>
                <select wire:model="restoreScope" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-2.5 py-1.5 text-xs">
                    <option value="files">Nur Dateien</option>
                    <option value="databases">Nur Datenbanken</option>
                    <option value="mail">Nur E-Mails</option>
                    <option value="full">Kompletter Restore</option>
                </select>
            </div>
            <div>
                <x-filament::button size="sm" color="warning" wire:click="triggerSelectiveRestore" wire:confirm="Selektiven Restore jetzt über rivocpd ausführen?" class="w-full">
                    Restore starten
                </x-filament::button>
            </div>
        </div>
    </div>
</div>
