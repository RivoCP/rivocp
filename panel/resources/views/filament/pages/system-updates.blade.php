<x-filament-panels::page>
    <div
        @if ($this->activeJobs->isNotEmpty() || ! empty($watchedJobIds))
            wire:poll.2s="pollActiveJobs"
        @endif
        x-on:rivocp-patch-completed.window="setTimeout(() => window.location.reload(), 1200)"
    >
    @if ($this->activeJobs->isNotEmpty())
        <div style="margin-bottom: 1.25rem; padding: 0.9rem 1.1rem; border-radius: 0.75rem; border: 1px solid rgba(14, 165, 233, 0.4); background: rgba(14, 165, 233, 0.08);">
            @foreach ($this->activeJobs as $activeJob)
                @php
                    $isRunning = strtolower((string) $activeJob->status) === 'running';
                    $pct = $isRunning ? 72 : 34;
                @endphp
                <div style="margin-bottom: {{ $loop->last ? '0' : '0.75rem' }};">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.4rem; font-size: 0.875rem;">
                        <div style="font-weight: 600;">
                            {{ \App\Support\RivoLang::label('Patch / Update wird installiert:', 'Installing patch / update:') }}
                            <span style="font-family: monospace;">{{ $activeJob->patch_id ?: $activeJob->channel }}</span>
                            <span style="opacity: 0.7; font-size: 0.75rem;">(Job #{{ $activeJob->id }})</span>
                        </div>
                        <x-filament::badge color="info">
                            {{ $isRunning ? \App\Support\RivoLang::label('Läuft…', 'Running…') : \App\Support\RivoLang::label('In Warteschlange…', 'Queued…') }}
                        </x-filament::badge>
                    </div>
                    <div style="height: 0.5rem; width: 100%; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">
                        <div style="height: 100%; width: {{ $pct }}%; border-radius: 9999px; background: linear-gradient(90deg, #0284c7, #38bdf8, #0284c7); transition: width 0.6s ease;"></div>
                    </div>
                    @if (! empty($activeJob->output))
                        <div style="font-size: 0.75rem; opacity: 0.75; margin-top: 0.3rem;">{{ $activeJob->output }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <x-filament::section class="mb-6">
        <x-slot name="heading">{{ \App\Support\RivoLang::label('1-Klick-Komplett-Update (Panel + SQL + Go-Agent rivocpd)', '1-Click Full Update (Panel + SQL + Go Agent rivocpd)') }}</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium mb-1.5 text-gray-700 dark:text-gray-200">Ziel-Server</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="serverId">
                        @foreach ($this->servers as $id => $name)
                            <option value="{{ $id }}">#{{ $id }} — {{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1.5 text-gray-700 dark:text-gray-200">{{ \App\Support\RivoLang::label('Update-Kanal', 'Update Channel') }}</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="channel">
                        <option value="stable">Stable (Signierte Releases mit SHA-256 — Produktion)</option>
                        <option value="dev">Dev (Neuester main-Branch — Testserver)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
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
                    @php
                        $isPatchRunning = $this->activeJobs->contains(fn ($j) => (string) $j->patch_id === (string) ($patch['id'] ?? ''));
                    @endphp
                    <div class="flex gap-2 shrink-0">
                        <x-filament::button size="sm" :disabled="$isPatchRunning" wire:click="applyHotfix('{{ $patch['id'] }}')" icon="heroicon-o-bolt">
                            {{ $isPatchRunning ? \App\Support\RivoLang::label('Wird installiert…', 'Installing…') : \App\Support\RivoLang::label('Patch anwenden', 'Apply Patch') }}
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
                        <th class="py-2 pr-3">{{ \App\Support\RivoLang::label('Kanal / Patch', 'Channel / Patch') }}</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2">Ausgabe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($this->recentJobs as $job)
                        @php
                            $st = strtolower((string) $job->status);
                            $stColor = match ($st) {
                                'completed', 'ok' => 'success',
                                'failed', 'error' => 'danger',
                                default => 'warning',
                            };
                        @endphp
                        <tr>
                            <td class="py-2 pr-3 font-mono">#{{ $job->id }}</td>
                            <td class="py-2 pr-3">
                                {{ match (strtolower((string) $job->job_type)) {
                                    'hotfix_apply' => \App\Support\RivoLang::label('Micro-Patch', 'Micro-Patch'),
                                    'hotfix_rollback' => \App\Support\RivoLang::label('Patch-Rollback', 'Patch Rollback'),
                                    'full_update' => \App\Support\RivoLang::label('Komplett-Update', 'Full Update'),
                                    default => $job->job_type,
                                } }}
                            </td>
                            <td class="py-2 pr-3 font-mono text-xs">{{ $job->patch_id ?: $job->channel }}</td>
                            <td class="py-2 pr-3">
                                <x-filament::badge :color="$stColor">
                                    {{ match ($st) {
                                        'completed', 'ok' => \App\Support\RivoLang::label('Abgeschlossen', 'Completed'),
                                        'failed', 'error' => \App\Support\RivoLang::label('Fehlgeschlagen', 'Failed'),
                                        'running' => \App\Support\RivoLang::label('Läuft', 'Running'),
                                        default => \App\Support\RivoLang::label('Ausstehend', 'Pending'),
                                    } }}
                                </x-filament::badge>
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
    </div>
</x-filament-panels::page>
