<div class="space-y-4">
    <style>
        .rivo-bk-box {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 14px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-bk-box {
            background: rgba(15, 23, 42, 0.4);
        }
        .rivo-bk-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 10px;
        }
    </style>

    <div class="rivo-bk-box space-y-3">
        <div>
            <h3 class="text-sm font-semibold">Stack- &amp; Volume-Backups (Lokal · S3 · Cloudflare R2)</h3>
            <p class="text-xs text-gray-500">Sichert <code>compose.yaml</code>, verschlüsselte <code>.env</code> und alle benannten Docker-Volumes konsistent als <code>.tar.zst</code>.</p>
        </div>

        <div class="rivo-bk-grid">
            <div>
                <label class="block text-xs font-medium mb-1">Speicherziel</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="storage_target">
                        <option value="local">Lokal (/var/backup/docker/)</option>
                        <option value="s3">S3-kompatibler Object Storage (AWS / MinIO)</option>
                        <option value="r2">Cloudflare R2</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Zeitplan</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="schedule">
                        <option value="manual">Sofort-Backup (Manuell)</option>
                        <option value="0 2 * * *">Täglich (02:00 Uhr)</option>
                        <option value="0 3 * * 0">Wöchentlich (Sonntag 03:00 Uhr)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            @if ($storage_target !== 'local')
                <div>
                    <label class="block text-xs font-medium mb-1">S3 / R2 Bucket</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="s3_bucket" placeholder="rivocp-backups" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Endpoint URL</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="url" wire:model="s3_endpoint" placeholder="https://<account>.r2.cloudflarestorage.com" />
                    </x-filament::input.wrapper>
                </div>
            @endif
        </div>

        <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer;">
            <input type="checkbox" wire:model="include_volumes" class="rounded border-gray-300 text-primary-600" />
            <span>Alle benannten Docker-Volumes &amp; eingebettete Datenbanken mitsichern</span>
        </label>

        <x-filament::button size="sm" color="primary" wire:click="triggerBackup">
            Backup jetzt starten
        </x-filament::button>
    </div>

    <div class="rivo-bk-box">
        <h3 class="text-sm font-semibold mb-2">Backup-Historie ({{ count($backups) }})</h3>
        @if (empty($backups))
            <p class="text-xs text-gray-500">Noch keine Backups für diesen Stack erstellt.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th class="py-2 pr-3">#</th>
                            <th class="py-2 pr-3">Ziel</th>
                            <th class="py-2 pr-3">Archiv</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2">Erstellt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($backups as $b)
                            @php
                                $col = match ($b['status']) {
                                    'completed', 'ok' => 'success',
                                    'failed', 'error' => 'danger',
                                    default => 'warning',
                                };
                            @endphp
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pr-3 font-mono">#{{ $b['id'] }}</td>
                                <td class="py-2 pr-3 uppercase font-semibold">{{ $b['storage_target'] }}</td>
                                <td class="py-2 pr-3 font-mono text-gray-500">{{ basename($b['archive_path']) }}</td>
                                <td class="py-2 pr-3"><x-filament::badge :color="$col" size="sm">{{ $b['status'] }}</x-filament::badge></td>
                                <td class="py-2 text-gray-500">{{ $b['created_at'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
