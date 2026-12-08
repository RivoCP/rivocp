<div class="space-y-4">
    <style>
        .rivo-dmarc-kpis {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
        }
        .rivo-dmarc-kpi {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 10px;
            padding: 12px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-dmarc-kpi {
            background: rgba(15, 23, 42, 0.4);
        }
    </style>

    @php
        $spfPct = $sumMessages > 0 ? round(($sumSpfPass / $sumMessages) * 100, 1) : 100;
        $dkimPct = $sumMessages > 0 ? round(($sumDkimPass / $sumMessages) * 100, 1) : 100;
    @endphp

    <div class="rivo-dmarc-kpis">
        <div class="rivo-dmarc-kpi">
            <div class="text-xs text-gray-500">Ausgewertete Mails</div>
            <div class="text-lg font-bold">{{ $sumMessages }}</div>
        </div>
        <div class="rivo-dmarc-kpi">
            <div class="text-xs text-gray-500">SPF bestanden</div>
            <div class="text-lg font-bold" style="color:#10b981;">{{ $spfPct }}%</div>
        </div>
        <div class="rivo-dmarc-kpi">
            <div class="text-xs text-gray-500">DKIM bestanden</div>
            <div class="text-lg font-bold" style="color:#10b981;">{{ $dkimPct }}%</div>
        </div>
        <div class="rivo-dmarc-kpi">
            <div class="text-xs text-gray-500">Fehlgeschlagen (Spoofing/Fehlkonfig)</div>
            <div class="text-lg font-bold" style="color:{{ $sumFailed > 0 ? '#ef4444' : '#10b981' }};">{{ $sumFailed }}</div>
        </div>
    </div>

    <div class="rivo-dmarc-kpi space-y-2">
        <div class="text-xs font-semibold">DMARC-RUA-Report (XML) importieren &amp; auswerten</div>
        <textarea
            wire:model="rawXml"
            rows="4"
            class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 p-2 font-mono text-xs"
            placeholder="<feedback><report_metadata>...</report_metadata><record>...</record></feedback>"
        ></textarea>
        <x-filament::button size="sm" color="primary" wire:click="importXml">
            DMARC-XML auswerten
        </x-filament::button>
    </div>

    @if (! empty($reports))
        <div class="rivo-dmarc-kpi overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="py-2 pr-3">Anbieter</th>
                        <th class="py-2 pr-3">Zeitraum</th>
                        <th class="py-2 pr-3">Mails</th>
                        <th class="py-2 pr-3">SPF / DKIM Pass</th>
                        <th class="py-2 pr-3">Fehlgeschlagen</th>
                        <th class="py-2">Absender-IPs</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reports as $rep)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 pr-3 font-semibold">{{ $rep['org_name'] }}</td>
                            <td class="py-2 pr-3 text-gray-500">{{ substr($rep['date_begin'], 0, 10) }} → {{ substr($rep['date_end'], 0, 10) }}</td>
                            <td class="py-2 pr-3">{{ $rep['total_messages'] }}</td>
                            <td class="py-2 pr-3">{{ $rep['spf_passed'] }} / {{ $rep['dkim_passed'] }}</td>
                            <td class="py-2 pr-3">
                                <x-filament::badge :color="$rep['dmarc_failed'] > 0 ? 'danger' : 'success'" size="sm">
                                    {{ $rep['dmarc_failed'] }}
                                </x-filament::badge>
                            </td>
                            <td class="py-2 font-mono text-gray-500">
                                {{ collect($rep['sources'])->pluck('ip')->filter()->unique()->take(3)->implode(', ') ?: '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-xs text-gray-500">Noch keine DMARC-RUA-Berichte für {{ $record->domain }} importiert.</p>
    @endif
</div>
