<div class="space-y-5">
    {{-- Active Collections as Clean Cards --}}
    <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                    Aktivierte Schutz-Collections ({{ count($activeCards) }})
                </h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Jede Karte entspricht einer aktiven CrowdSec-Hub-Collection für diesen Server.
                </p>
            </div>
            <x-filament::button type="button" size="xs" color="gray" wire:click="refreshHub" icon="heroicon-o-arrow-path">
                Hub aktualisieren ({{ $totalCatalogCount }})
            </x-filament::button>
        </div>

        @if (empty($activeCards))
            <div class="rounded-xl border border-dashed border-gray-300 dark:border-white/15 px-4 py-6 text-center text-xs text-gray-500">
                Noch keine Collections aktiviert — wähle unten passende Schutz-Collections aus dem CrowdSec Hub aus.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach ($activeCards as $card)
                    <div class="flex flex-col justify-between rounded-xl border border-emerald-500/25 bg-emerald-500/[0.04] dark:bg-emerald-500/[0.07] p-3.5">
                        <div class="space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-mono text-xs font-semibold text-gray-900 dark:text-white truncate" title="{{ $card['name'] }}">
                                        {{ $card['name'] }}
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                        @if ($card['version'] !== '')
                                            <span class="inline-flex items-center rounded bg-gray-900/10 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[10px] font-medium text-gray-700 dark:text-gray-300">
                                                {{ $card['version'] }}
                                            </span>
                                        @endif
                                        @if ($card['official'])
                                            <span class="inline-flex items-center rounded bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">
                                                Offiziell
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded bg-sky-500/15 px-1.5 py-0.5 text-[10px] font-medium text-sky-700 dark:text-sky-300">
                                                Community
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    wire:click="removeCollection('{{ addslashes($card['name']) }}')"
                                    title="Collection entfernen"
                                    class="shrink-0 rounded-lg p-1 text-gray-400 hover:bg-rose-500/15 hover:text-rose-600 dark:hover:text-rose-400 transition"
                                >
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>

                            <p class="text-xs text-gray-600 dark:text-gray-300 line-clamp-2">
                                {{ $card['description'] ?: 'Keine Beschreibung verfügbar.' }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- CrowdSec Hub Browser to Add More Collections --}}
    <div class="pt-3 border-t border-gray-200 dark:border-white/10 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                Weitere Collections aus dem CrowdSec Hub hinzufügen
            </h4>
            <div class="w-full sm:w-72">
                <input
                    type="text"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Suchen (z. B. wordpress, http-cve, mariadb)…"
                    class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 py-1.5 text-xs text-gray-900 dark:text-white focus:border-primary-500 focus:ring-primary-500"
                />
            </div>
        </div>

        @if (empty($availableCards))
            <p class="text-xs text-gray-500">Keine passenden Collections gefunden.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5">
                @foreach ($availableCards as $card)
                    <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/60 p-3">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold text-gray-800 dark:text-gray-100 truncate" title="{{ $card['name'] }}">
                                    {{ $card['name'] }}
                                </span>
                                @if ($card['version'] !== '')
                                    <span class="shrink-0 rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[10px] text-gray-600 dark:text-gray-300">
                                        {{ $card['version'] }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2">
                                {{ $card['description'] ?: 'Keine Beschreibung verfügbar.' }}
                            </p>
                        </div>

                        <div class="mt-2.5 flex items-center justify-between">
                            <span class="text-[10px] text-gray-400">
                                {{ $card['official'] ? 'Offiziell' : ($card['author'] ?: 'Community') }}
                            </span>
                            <button
                                type="button"
                                wire:click="addCollection('{{ addslashes($card['name']) }}')"
                                class="inline-flex items-center gap-1 rounded-lg bg-primary-500/10 px-2.5 py-1 text-xs font-semibold text-primary-700 dark:text-primary-300 hover:bg-primary-500/20 transition"
                            >
                                <i class="fa-solid fa-plus text-[10px]"></i> Aktivieren
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
