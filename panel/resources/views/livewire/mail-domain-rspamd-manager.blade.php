<div class="space-y-5">
    {{-- Live Rspamd Status & Domain KPIs --}}
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;padding:12px 16px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);background:rgba(148,163,184,0.06);">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            @if ($rspamd['online'])
                <span class="rivo-fa-badge rivo-tone-emerald">
                    <i class="fa-solid fa-shield-halved"></i> Rspamd aktiv
                </span>
            @else
                <span class="rivo-fa-badge rivo-tone-amber">
                    <i class="fa-solid fa-triangle-exclamation"></i> Rspamd-API nicht erreichbar
                </span>
            @endif
            <span style="font-size:12px;color:#64748b;">
                Mandantengetrennte Auswertung ausschließlich für <strong>&#64;{{ $rspamd['domain'] }}</strong>
            </span>
        </div>
        @if ($isAdmin && $rspamd['online'])
            <span style="font-size:12px;color:#64748b;">
                Server gesamt: <strong>{{ $rspamd['server_stats']['scanned'] }}</strong> gescannt · <strong>{{ $rspamd['server_stats']['rejected'] }}</strong> abgewiesen
            </span>
        @endif
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div style="padding:14px 16px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);">
            <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">
                <i class="fa-solid fa-envelope-open-text" style="margin-right:4px;"></i> Gescannt
            </div>
            <div style="font-size:22px;font-weight:700;margin-top:4px;">{{ $rspamd['domain_stats']['scanned'] }}</div>
        </div>
        <div style="padding:14px 16px;border-radius:10px;border:1px solid rgba(16,185,129,0.25);">
            <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#059669;">
                <i class="fa-solid fa-circle-check" style="margin-right:4px;"></i> Sauber (Ham)
            </div>
            <div style="font-size:22px;font-weight:700;margin-top:4px;color:#059669;">{{ $rspamd['domain_stats']['ham'] }}</div>
        </div>
        <div style="padding:14px 16px;border-radius:10px;border:1px solid rgba(245,158,11,0.28);">
            <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#d97706;">
                <i class="fa-solid fa-filter" style="margin-right:4px;"></i> Spam / Markiert
            </div>
            <div style="font-size:22px;font-weight:700;margin-top:4px;color:#d97706;">{{ $rspamd['domain_stats']['spam'] }}</div>
        </div>
        <div style="padding:14px 16px;border-radius:10px;border:1px solid rgba(239,68,68,0.25);">
            <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#dc2626;">
                <i class="fa-solid fa-ban" style="margin-right:4px;"></i> Abgewiesen / Grey
            </div>
            <div style="font-size:22px;font-weight:700;margin-top:4px;color:#dc2626;">
                {{ $rspamd['domain_stats']['rejected'] + $rspamd['domain_stats']['greylisted'] }}
            </div>
        </div>
    </div>

    {{-- Domain Policy --}}
    <div style="padding:16px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);">
        <div style="font-weight:600;font-size:14px;margin-bottom:4px;">
            <i class="fa-solid fa-sliders" style="margin-right:6px;color:#10b981;"></i> Spamfilter-Richtlinie für &#64;{{ $rspamd['domain'] }}
        </div>
        <p style="font-size:12.5px;color:#64748b;margin-bottom:12px;">
            Steuert Schwellenwerte für Greylisting, Spam-Markierung und Ablehnung für alle Postfächer dieser Domain.
        </p>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <select wire:model="policyId" class="fi-input rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" style="min-width:260px;">
                <option value="0">— Standard / Keine eigene Richtlinie —</option>
                @foreach ($policies as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
            <x-filament::button wire:click="savePolicy" icon="heroicon-o-check" size="sm">
                Richtlinie speichern
            </x-filament::button>
        </div>
    </div>

    {{-- Domain Whitelist / Blacklist --}}
    <div style="padding:16px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);">
        <div style="font-weight:600;font-size:14px;margin-bottom:4px;">
            <i class="fa-solid fa-list-check" style="margin-right:6px;color:#0ea5e9;"></i> Whitelist &amp; Blacklist (nur &#64;{{ $rspamd['domain'] }})
        </div>
        <p style="font-size:12.5px;color:#64748b;margin-bottom:12px;">
            Erlauben oder blockieren Sie bestimmte Absender-Adressen oder ganze Domains (z. B. <code>&#64;partner.de</code>).
        </p>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
            <select wire:model="newWbType" class="fi-input rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                <option value="W">Whitelist (Erlauben)</option>
                <option value="B">Blacklist (Blockieren)</option>
            </select>
            <input
                type="text"
                wire:model="newWbEmail"
                placeholder="absender@example.com oder @example.com"
                class="fi-input rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm"
                style="min-width:260px;flex:1;"
            />
            <x-filament::button wire:click="addWbEntry" icon="heroicon-o-plus" size="sm" color="info">
                Hinzufügen
            </x-filament::button>
        </div>

        @if ($wbList->isEmpty())
            <p style="font-size:12.5px;color:#94a3b8;">Noch keine Whitelist- oder Blacklist-Einträge für diese Domain.</p>
        @else
            <div style="display:flex;flex-direction:column;gap:6px;">
                @foreach ($wbList as $entry)
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;border-radius:8px;border:1px solid rgba(148,163,184,0.2);">
                        <div style="display:flex;align-items:center;gap:8px;">
                            @if ($entry->wb === 'W')
                                <span class="rivo-fa-chip rivo-tone-emerald"><i class="fa-solid fa-check"></i> Whitelist</span>
                            @else
                                <span class="rivo-fa-chip rivo-tone-red"><i class="fa-solid fa-ban"></i> Blacklist</span>
                            @endif
                            <code style="font-size:12.5px;">{{ $entry->email }}</code>
                        </div>
                        <button
                            type="button"
                            wire:click="deleteWbEntry({{ (int) $entry->wblist_id }})"
                            style="background:transparent;border:none;color:#dc2626;cursor:pointer;font-size:12px;"
                            title="Entfernen"
                        >
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Recent Domain-Scoped Scan History --}}
    <div style="padding:16px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);">
        <div style="font-weight:600;font-size:14px;margin-bottom:10px;">
            <i class="fa-solid fa-clock-rotate-left" style="margin-right:6px;color:#6366f1;"></i> Letzte Rspamd-Prüfungen (&#64;{{ $rspamd['domain'] }})
        </div>
        @if (empty($rspamd['history']))
            <p style="font-size:12.5px;color:#94a3b8;">Noch keine gescannten E-Mails für &#64;{{ $rspamd['domain'] }} im aktuellen Rspamd-Verlauf.</p>
        @else
            <div style="overflow-x:auto;">
                <table class="w-full text-xs text-left">
                    <thead style="color:#64748b;border-bottom:1px solid rgba(148,163,184,0.2);">
                        <tr>
                            <th class="py-2 pr-3">Zeit</th>
                            <th class="py-2 pr-3">Absender</th>
                            <th class="py-2 pr-3">Empfänger</th>
                            <th class="py-2 pr-3">Aktion</th>
                            <th class="py-2">Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rspamd['history'] as $h)
                            <tr style="border-bottom:1px solid rgba(148,163,184,0.12);">
                                <td class="py-2 pr-3 whitespace-nowrap">{{ $h['time'] }}</td>
                                <td class="py-2 pr-3">{{ \Illuminate\Support\Str::limit($h['sender'], 32) }}</td>
                                <td class="py-2 pr-3">{{ \Illuminate\Support\Str::limit($h['recipient'], 32) }}</td>
                                <td class="py-2 pr-3">
                                    @php
                                        $tone = match ($h['action']) {
                                            'no action' => 'emerald',
                                            'reject', 'soft reject' => 'red',
                                            'greylist' => 'sky',
                                            default => 'amber',
                                        };
                                    @endphp
                                    <span class="rivo-fa-chip rivo-tone-{{ $tone }}">{{ $h['action'] }}</span>
                                </td>
                                <td class="py-2 font-mono">{{ $h['score'] }} / {{ $h['required_score'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
