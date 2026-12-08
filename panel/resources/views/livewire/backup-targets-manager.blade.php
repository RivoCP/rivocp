<div class="space-y-4">
    <style>
        .rivo-bkt-box {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 14px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-bkt-box { background: rgba(15, 23, 42, 0.4); }
        .rivo-bkt-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 10px;
        }
    </style>

    <div class="rivo-bkt-box space-y-3">
        <div>
            <h3 class="text-sm font-semibold">Zentrale Backup-Speicherziele (Lokal · S3 · Cloudflare R2 · SFTP)</h3>
            <p class="text-xs text-gray-500">Einmal zentral einrichten (Zugangsdaten AES-256 verschlüsselt) — sofort in Websites, Datenbanken &amp; Docker-Stacks auswählbar.</p>
        </div>

        <div class="rivo-bkt-grid">
            <div>
                <label class="block text-xs font-medium mb-1">Bezeichnung</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="name" placeholder="Cloudflare R2 Offsite / Storage Box" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Protokoll</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="driver">
                        <option value="local">Lokal (/var/backup/...)</option>
                        <option value="r2">Cloudflare R2</option>
                        <option value="s3">S3-kompatibel (AWS / MinIO / Wasabi)</option>
                        <option value="sftp">SFTP / Hetzner Storage Box</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">{{ $driver === 'local' ? 'Lokaler Pfad' : 'Bucket / Ziel-Pfad' }}</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="bucket_or_path" placeholder="/var/backup/rivocp" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Aufbewahrung (Tage)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="retention_days" min="1" max="3650" />
                </x-filament::input.wrapper>
            </div>
            @if ($driver !== 'local')
                <div>
                    <label class="block text-xs font-medium mb-1">Endpoint / Host</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="endpoint" placeholder="https://<account>.r2.cloudflarestorage.com" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Access Key / Benutzer</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="access_key" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Secret Key / Passwort</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="password" autocomplete="new-password" wire:model="secret_key" />
                    </x-filament::input.wrapper>
                </div>
            @endif
        </div>

        <x-filament::button size="sm" color="primary" wire:click="addTarget">
            Speicherziel hinzufügen
        </x-filament::button>
    </div>

    <div class="rivo-bkt-box">
        <h3 class="text-sm font-semibold mb-2">Konfigurierte Speicherziele ({{ count($targets) }})</h3>
        @if (empty($targets))
            <p class="text-xs text-gray-500">Noch keine zentralen Backup-Ziele angelegt.</p>
        @else
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="py-2 pr-3">Name</th>
                        <th class="py-2 pr-3">Typ</th>
                        <th class="py-2 pr-3">Ziel / Bucket</th>
                        <th class="py-2 pr-3">Retention</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($targets as $t)
                        @php
                            $stCol = match ($t['last_test_status']) {
                                'ok' => 'success',
                                'failed' => 'danger',
                                default => 'gray',
                            };
                        @endphp
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 pr-3 font-semibold">{{ $t['name'] }}</td>
                            <td class="py-2 pr-3"><x-filament::badge color="info" size="sm">{{ strtoupper($t['driver']) }}</x-filament::badge></td>
                            <td class="py-2 pr-3 font-mono text-gray-500">{{ $t['bucket_or_path'] }}</td>
                            <td class="py-2 pr-3">{{ $t['retention_days'] }} Tage</td>
                            <td class="py-2 pr-3"><x-filament::badge :color="$stCol" size="sm">{{ $t['last_test_status'] }}</x-filament::badge></td>
                            <td class="py-2 text-right" style="display:flex;gap:6px;justify-content:flex-end;">
                                <x-filament::button size="xs" color="gray" wire:click="testTarget({{ $t['id'] }})">Testen</x-filament::button>
                                <x-filament::button size="xs" color="danger" wire:click="deleteTarget({{ $t['id'] }})">Löschen</x-filament::button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
