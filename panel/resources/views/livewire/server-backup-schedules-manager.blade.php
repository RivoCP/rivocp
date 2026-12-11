<div class="space-y-5">
    {{-- Recurring Backup Schedules --}}
    <div class="space-y-3">
        <div class="text-xs font-semibold text-gray-900 dark:text-white">Neuen Backup-Zeitplan anlegen</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
            <div>
                <label class="block text-xs font-medium mb-1">Bezeichnung</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="name" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Intervall</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="frequency">
                        <option value="daily">Täglich</option>
                        <option value="weekly">Wöchentlich (Sonntags)</option>
                        <option value="monthly">Monatlich (1. des Monats)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Uhrzeit (Stunde 0–23)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" min="0" max="23" wire:model="runHour" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Aufbewahrung (Tage)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" min="1" max="365" wire:model="retentionDays" />
                </x-filament::input.wrapper>
            </div>
        </div>
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding-top:4px;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:16px;" class="text-xs text-gray-700 dark:text-gray-300">
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="includeFiles" /> Website-Dateien</label>
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="includeDatabases" /> Datenbanken</label>
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="includeMail" /> E-Mail-Postfächer</label>
            </div>
            <x-filament::button size="sm" color="primary" wire:click="createSchedule">
                Zeitplan speichern
            </x-filament::button>
        </div>

        @if($schedules->isNotEmpty())
            <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
                @foreach($schedules as $s)
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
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
    <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:16px;" class="space-y-3">
        <div class="text-xs font-semibold text-gray-900 dark:text-white">Selektiver 1-Klick-Restore</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;align-items:end;">
            <div style="grid-column:span 2 / span 2;">
                <label class="block text-xs font-medium mb-1">Archiv-Pfad (unter /var/backup/)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="restoreArchivePath" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Umfang</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="restoreScope">
                        <option value="files">Nur Dateien</option>
                        <option value="databases">Nur Datenbanken</option>
                        <option value="mail">Nur E-Mails</option>
                        <option value="full">Kompletter Restore</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <x-filament::button size="sm" color="warning" wire:click="triggerSelectiveRestore" wire:confirm="Selektiven Restore jetzt über rivocpd ausführen?">
                    Restore starten
                </x-filament::button>
            </div>
        </div>
    </div>
</div>
