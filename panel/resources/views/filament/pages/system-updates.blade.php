<x-filament-panels::page>
    <x-filament::section class="mb-6">
        <x-slot name="heading">1-Klick Full-Update (Panel + SQL + Go Agent rivocpd)</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium mb-1">Ziel-Server</label>
                <select wire:model="serverId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                    @foreach ($this->servers as $id => $name)
                        <option value="{{ $id }}">#{{ $id }} — {{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Update-Channel</label>
                <select wire:model="channel" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                    <option value="stable">Stable (Signierte Releases mit SHA-256 — Produktion)</option>
                    <option value="dev">Dev (Neuester main-Branch — Testserver)</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-filament::button wire:click="triggerFullUpdate" icon="heroicon-o-arrow-down-tray">
                Jetzt aktualisieren
            </x-filament::button>
            <x-filament::button color="gray" wire:click="syncCatalog" icon="heroicon-o-arrow-path">
                Auf neue Patches prüfen
            </x-filament::button>
        </div>
    </x-filament::section>

    <x-filament::section class="mb-6">
        <x-slot name="heading">Sofort-Hotfixes / Micro-Patches (&lt; 2 Sekunden, SHA-256 verifiziert)</x-slot>
        <div class="space-y-3">
            @forelse ($this->pendingPatches as $patch)
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 p-3 rounded-xl border border-gray-200 dark:border-gray-700">
                    <div>
                        <div class="font-semibold">
                            <span class="font-mono text-xs px-2 py-0.5 rounded bg-sky-500/15 text-sky-500 mr-2">{{ $patch['id'] }}</span>
                            {{ $patch['title'] ?? $patch['id'] }}
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ $patch['description'] ?? '' }}</p>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <x-filament::button size="sm" wire:click="applyHotfix('{{ $patch['id'] }}')" icon="heroicon-o-bolt">
                            Patch anwenden
                        </x-filament::button>
                    </div>
                </div>
            @empty
                <div class="flex items-center gap-2 rounded-lg bg-emerald-500/10 px-3 py-2 text-sm text-emerald-700 dark:text-emerald-300">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Alle verfügbaren Hotfixes sind auf diesem Server bereits installiert — keine offenen Patches.</span>
                </div>
            @endforelse

            @if (! empty($this->installedPatches))
                <details class="pt-2">
                    <summary class="cursor-pointer text-xs font-medium text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        Bereits installierte Hotfixes ({{ count($this->installedPatches) }}) anzeigen / Rollback
                    </summary>
                    <div class="mt-2 space-y-2">
                        @foreach ($this->installedPatches as $patch)
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 p-3 rounded-xl border border-gray-200/70 dark:border-gray-800 bg-gray-50/50 dark:bg-white/[0.02]">
                                <div>
                                    <div class="font-medium text-sm flex items-center gap-2">
                                        <span class="font-mono text-xs px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">{{ $patch['id'] }}</span>
                                        <span>{{ $patch['title'] ?? $patch['id'] }}</span>
                                        <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                            Installiert
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">{{ $patch['description'] ?? '' }}</p>
                                </div>
                                <div class="flex gap-2 shrink-0">
                                    <x-filament::button size="sm" color="gray" wire:click="rollbackHotfix('{{ $patch['id'] }}')" icon="heroicon-o-arrow-uturn-left">
                                        Rollback
                                    </x-filament::button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Update- &amp; Patch-Verlauf</x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-gray-500 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th class="py-2 pr-3">#</th>
                        <th class="py-2 pr-3">Typ</th>
                        <th class="py-2 pr-3">Channel / Patch</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2">Ausgabe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($this->recentJobs as $job)
                        @php
                            $st = strtolower((string) $job->status);
                            $badgeClass = match ($st) {
                                'completed', 'ok' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
                                'failed', 'error' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                                default => 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
                            };
                        @endphp
                        <tr>
                            <td class="py-2 pr-3 font-mono">#{{ $job->id }}</td>
                            <td class="py-2 pr-3">{{ $job->job_type }}</td>
                            <td class="py-2 pr-3 font-mono text-xs">{{ $job->patch_id ?: $job->channel }}</td>
                            <td class="py-2 pr-3">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $job->status }}
                                </span>
                            </td>
                            <td class="py-2 text-xs text-gray-500">{{ $job->output }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-gray-400">Noch keine Updates ausgeführt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
