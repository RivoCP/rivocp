<div class="rivo-cs-mgr">
    <style>
        .rivo-cs-mgr { display: flex; flex-direction: column; gap: 1.25rem; }
        .rivo-cs-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.75rem; }
        .rivo-cs-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 0.75rem; }
        @media (min-width: 768px) { .rivo-cs-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1280px) { .rivo-cs-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .rivo-cs-card {
            display: flex; flex-direction: column; justify-content: space-between; gap: 0.5rem;
            padding: 0.875rem 1rem; border-radius: 0.625rem;
            border: 1px solid #e2e8f0; background: #ffffff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .dark .rivo-cs-card { border-color: rgba(255,255,255,0.1); background: rgba(15, 23, 42, 0.6); }
        .rivo-cs-card--active {
            border-color: rgba(16, 185, 129, 0.35);
            background: rgba(16, 185, 129, 0.045);
        }
        .dark .rivo-cs-card--active {
            border-color: rgba(16, 185, 129, 0.35);
            background: rgba(16, 185, 129, 0.08);
        }
        .rivo-cs-card-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.5rem; }
        .rivo-cs-name { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.78rem; font-weight: 600; color: #0f172a; word-break: break-all; }
        .dark .rivo-cs-name { color: #f8fafc; }
        .rivo-cs-badges { display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; margin-top: 0.35rem; }
        .rivo-cs-badge { display: inline-flex; align-items: center; padding: 0.12rem 0.45rem; border-radius: 0.35rem; font-size: 0.68rem; font-weight: 600; line-height: 1.25; }
        .rivo-cs-badge--ver { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; background: rgba(100,116,139,0.12); color: #475569; }
        .dark .rivo-cs-badge--ver { background: rgba(255,255,255,0.1); color: #cbd5e1; }
        .rivo-cs-badge--official { background: rgba(16,185,129,0.14); color: #047857; }
        .dark .rivo-cs-badge--official { background: rgba(16,185,129,0.2); color: #6ee7b7; }
        .rivo-cs-badge--community { background: rgba(14,165,233,0.14); color: #0369a1; }
        .dark .rivo-cs-badge--community { background: rgba(14,165,233,0.2); color: #7dd3fc; }
        .rivo-cs-desc { font-size: 0.75rem; line-height: 1.45; color: #475569; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .dark .rivo-cs-desc { color: #94a3b8; }
        .rivo-cs-remove {
            flex-shrink: 0; width: 1.65rem; height: 1.65rem; border-radius: 0.4rem;
            display: inline-flex; align-items: center; justify-content: center;
            color: #94a3b8; background: transparent; border: none; cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .rivo-cs-remove:hover { background: rgba(244,63,94,0.14); color: #e11d48; }
        .rivo-cs-card-foot { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding-top: 0.4rem; border-top: 1px solid rgba(148,163,184,0.18); margin-top: 0.25rem; }
        .rivo-cs-add {
            display: inline-flex; align-items: center; gap: 0.35rem;
            padding: 0.3rem 0.65rem; border-radius: 0.45rem; border: none; cursor: pointer;
            font-size: 0.72rem; font-weight: 600;
            background: rgba(16, 185, 129, 0.14); color: #047857;
            transition: background 0.15s ease;
        }
        .dark .rivo-cs-add { background: rgba(16, 185, 129, 0.22); color: #6ee7b7; }
        .rivo-cs-add:hover { background: rgba(16, 185, 129, 0.24); }
        .rivo-cs-divider { border-top: 1px solid #e2e8f0; padding-top: 1.15rem; }
        .dark .rivo-cs-divider { border-color: rgba(255,255,255,0.1); }
        .rivo-cs-search {
            width: 100%; max-width: 20rem; padding: 0.45rem 0.75rem; border-radius: 0.5rem;
            border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; font-size: 0.8rem;
        }
        .dark .rivo-cs-search { border-color: rgba(255,255,255,0.15); background: #0f172a; color: #f8fafc; }
    </style>

    {{-- Active Collections as Clean Cards --}}
    <div>
        <div class="rivo-cs-header">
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
            <div style="border: 1px dashed #cbd5e1; border-radius: 0.625rem; padding: 1.5rem; text-align: center;" class="text-xs text-gray-500">
                Noch keine Collections aktiviert — wähle unten passende Schutz-Collections aus dem CrowdSec Hub aus.
            </div>
        @else
            <div class="rivo-cs-grid">
                @foreach ($activeCards as $card)
                    <div class="rivo-cs-card rivo-cs-card--active">
                        <div>
                            <div class="rivo-cs-card-top">
                                <div style="min-width: 0;">
                                    <div class="rivo-cs-name" title="{{ $card['name'] }}">{{ $card['name'] }}</div>
                                    <div class="rivo-cs-badges">
                                        @if ($card['version'] !== '')
                                            <span class="rivo-cs-badge rivo-cs-badge--ver">{{ $card['version'] }}</span>
                                        @endif
                                        @if ($card['official'])
                                            <span class="rivo-cs-badge rivo-cs-badge--official">Offiziell</span>
                                        @else
                                            <span class="rivo-cs-badge rivo-cs-badge--community">Community</span>
                                        @endif
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    wire:click="removeCollection('{{ addslashes($card['name']) }}')"
                                    title="Collection entfernen"
                                    class="rivo-cs-remove"
                                >
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>
                        </div>

                        <p class="rivo-cs-desc">
                            {{ $card['description'] ?: 'Keine Beschreibung verfügbar.' }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- CrowdSec Hub Browser --}}
    <div class="rivo-cs-divider">
        <div class="rivo-cs-header">
            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                Weitere Collections aus dem CrowdSec Hub hinzufügen
            </h4>
            <input
                type="text"
                wire:model.live.debounce.250ms="search"
                placeholder="Suchen (z. B. wordpress, http-cve, mariadb)…"
                class="rivo-cs-search"
            />
        </div>

        @if (empty($availableCards))
            <p class="text-xs text-gray-500">Keine passenden Collections gefunden.</p>
        @else
            <div class="rivo-cs-grid">
                @foreach ($availableCards as $card)
                    <div class="rivo-cs-card">
                        <div>
                            <div class="rivo-cs-card-top">
                                <span class="rivo-cs-name" title="{{ $card['name'] }}">{{ $card['name'] }}</span>
                                @if ($card['version'] !== '')
                                    <span class="rivo-cs-badge rivo-cs-badge--ver">{{ $card['version'] }}</span>
                                @endif
                            </div>
                            <p class="rivo-cs-desc" style="margin-top: 0.4rem;">
                                {{ $card['description'] ?: 'Keine Beschreibung verfügbar.' }}
                            </p>
                        </div>

                        <div class="rivo-cs-card-foot">
                            <span class="rivo-cs-badge {{ $card['official'] ? 'rivo-cs-badge--official' : 'rivo-cs-badge--community' }}">
                                {{ $card['official'] ? 'Offiziell' : ($card['author'] ?: 'Community') }}
                            </span>
                            <button
                                type="button"
                                wire:click="addCollection('{{ addslashes($card['name']) }}')"
                                class="rivo-cs-add"
                            >
                                <i class="fa-solid fa-plus" style="font-size: 0.65rem;"></i> Aktivieren
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
