<div class="space-y-4">
    <style>
        .rivo-gitc-box {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 14px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-gitc-box { background: rgba(15, 23, 42, 0.4); }
        .rivo-gitc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
        }
    </style>

    <div class="rivo-gitc-box space-y-3">
        <div>
            <h3 class="text-sm font-semibold">GitHub-Konto verbinden (Personal Access Token)</h3>
            <p class="text-xs text-gray-500">
                Verbundene Konten &amp; Repositories stehen direkt in den <strong>Git-Deploy</strong>-Tabs jeder Website und jedes Docker-Stacks zur Auswahl bereit.
                Der Token wird AES-256 verschlüsselt gespeichert (Rechte: <code>Metadata: Read</code>, <code>Webhooks: Write</code>, <code>Deploy keys: Write</code>).
            </p>
        </div>

        <div class="rivo-gitc-grid">
            <div>
                <label class="block text-xs font-medium mb-1">Bezeichnung</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="connLabel" placeholder="Hauptkonto / Organisation" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">GitHub Token (PAT)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="password" autocomplete="new-password" wire:model="connToken" placeholder="github_pat_..." />
                </x-filament::input.wrapper>
            </div>
        </div>

        <x-filament::button size="sm" color="primary" wire:click="connectAccount">
            Verbindung prüfen &amp; Repos laden
        </x-filament::button>
    </div>

    <div class="rivo-gitc-box">
        <h3 class="text-sm font-semibold mb-2">Verbundene Konten ({{ count($connections) }})</h3>
        @if (empty($connections))
            <p class="text-xs text-gray-500">Noch kein GitHub-Konto verbunden.</p>
        @else
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="py-2 pr-3">Bezeichnung</th>
                        <th class="py-2 pr-3">Account</th>
                        <th class="py-2 pr-3">Repos</th>
                        <th class="py-2 pr-3">Letzter Sync</th>
                        <th class="py-2 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($connections as $c)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 pr-3 font-semibold">{{ $c['label'] }}</td>
                            <td class="py-2 pr-3 font-mono">@{{ $c['github_login'] }}</td>
                            <td class="py-2 pr-3">{{ $c['repo_count'] }}</td>
                            <td class="py-2 pr-3 text-gray-500">{{ $c['last_synced_at'] }}</td>
                            <td class="py-2 text-right" style="display:flex;gap:6px;justify-content:flex-end;">
                                <x-filament::button size="xs" color="gray" wire:click="syncConnection({{ $c['id'] }})">Sync</x-filament::button>
                                <x-filament::button size="xs" color="danger" wire:click="deleteConnection({{ $c['id'] }})">Entfernen</x-filament::button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
