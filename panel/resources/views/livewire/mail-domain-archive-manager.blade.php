<div class="space-y-4">
    <style>
        .rivo-arch-card {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 16px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-arch-card {
            background: rgba(15, 23, 42, 0.4);
        }
        .rivo-arch-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 14px;
        }
    </style>

    <div class="rivo-arch-card space-y-4">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
            <div>
                <h3 class="text-sm font-semibold">Revisionssichere E-Mail-Archivierung (GoBD)</h3>
                <p class="text-xs text-gray-500">
                    Kopiert ein- und ausgehende E-Mails für <strong>{{ $record->domain }}</strong> direkt auf Postfix-Ebene (<code>sender_bcc_maps</code> / <code>recipient_bcc_maps</code>), bevor Nutzer Nachrichten löschen können.
                </p>
            </div>
            <x-filament::badge :color="$active ? 'success' : 'gray'">
                {{ $active ? 'Archivierung aktiv' : 'Inaktiv' }}
            </x-filament::badge>
        </div>

        <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;cursor:pointer;">
            <input type="checkbox" wire:model.live="active" class="rounded border-gray-300 text-primary-600" />
            <span>Domain-weite E-Mail-Archivierung aktivieren</span>
        </label>

        <div class="rivo-arch-grid">
            <div>
                <label class="block text-xs font-medium mb-1">Archivierungs-Modus</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="mode">
                        <option value="readonly_mailbox">Read-Only Archiv-Postfach (Dovecot ACL lrs)</option>
                        <option value="external_journal">Externes Archiv- / Journal-Ziel (BCC)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">Richtung</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="direction">
                        <option value="both">Eingehend &amp; Ausgehend (GoBD empfohlen)</option>
                        <option value="inbound">Nur Eingehend (recipient_bcc)</option>
                        <option value="outbound">Nur Ausgehend (sender_bcc)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">Archiv-Zieladresse</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="email" wire:model="target_address" placeholder="archiv@{{ $record->domain }}" />
                </x-filament::input.wrapper>
                @error('target_address') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">Aufbewahrungsfrist (Jahre)</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="retention_years">
                        <option value="1">1 Jahr</option>
                        <option value="3">3 Jahre</option>
                        <option value="6">6 Jahre (Handelsbriefe § 257 HGB)</option>
                        <option value="10">10 Jahre (Buchungsbelege / GoBD)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:18px;font-size:12.5px;">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                <input type="checkbox" wire:model="worm_readonly" class="rounded border-gray-300 text-primary-600" />
                <span>WORM Read-Only-Schutz (Dovecot ACL ohne Löschrecht <code>e/t/x</code>)</span>
            </label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                <input type="checkbox" wire:model="sha256_seal" class="rounded border-gray-300 text-primary-600" />
                <span>SHA-256 Integritäts-Versiegelung pro archivierte Nachricht</span>
            </label>
        </div>

        <div>
            <x-filament::button wire:click="save" color="primary">
                Archivierungs-Richtlinie speichern &amp; auf Server anwenden
            </x-filament::button>
        </div>
    </div>
</div>
