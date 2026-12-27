<div class="space-y-4">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
            <x-filament::button
                size="sm"
                :color="$diagTab === 'config' ? 'primary' : 'gray'"
                :outlined="$diagTab !== 'config'"
                icon="heroicon-o-shield-check"
                wire:click="$set('diagTab', 'config')"
            >
                Server-Konfigurationscheck
            </x-filament::button>
            <x-filament::button
                size="sm"
                :color="$diagTab === 'domains' ? 'primary' : 'gray'"
                :outlined="$diagTab !== 'domains'"
                icon="heroicon-o-globe-alt"
                wire:click="$set('diagTab', 'domains')"
            >
                Massen-Domain-Validierung
                @if(count($domainResults) > 0)
                    ({{ count($domainResults) }})
                @endif
            </x-filament::button>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            <x-filament::button size="sm" color="primary" wire:click="runSelfCheck" icon="heroicon-m-arrow-path">
                Server prüfen
            </x-filament::button>
            <x-filament::button size="sm" color="gray" wire:click="runDomainValidation" icon="heroicon-m-check-badge">
                Alle Domains validieren
            </x-filament::button>
        </div>
    </div>

    @if($diagTab === 'config')
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px;">
            @foreach($serverChecks as $c)
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                    <div style="min-width:0;flex:1 1 auto;">
                        <div class="font-semibold text-gray-900 dark:text-white">{{ $c['check'] }}</div>
                        <div class="mt-0.5 text-gray-600 dark:text-gray-300">{{ $c['detail'] }}</div>
                        @if(! empty($c['hint']))
                            <div class="mt-1 font-mono text-amber-600 dark:text-amber-400" style="font-size:11px;">Hinweis: {{ $c['hint'] }}</div>
                        @endif
                    </div>
                    <div style="flex-shrink:0;white-space:nowrap;">
                        <x-filament::badge size="sm" :color="$c['status'] === 'ok' ? 'success' : ($c['status'] === 'warn' ? 'warning' : 'danger')">
                            {{ $c['status'] === 'ok' ? 'OK' : ($c['status'] === 'warn' ? 'Warnung' : 'Fehler') }}
                        </x-filament::badge>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="overflow-x-auto">
            @if(count($domainResults) === 0)
                <div class="py-6 text-center text-xs text-gray-500">
                    Klicke oben auf <strong>„Alle Domains validieren“</strong>, um DNS, DocumentRoots, SSL &amp; Mail-Einträge aller aktiven Domains zu prüfen.
                </div>
            @else
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                            <th class="pb-2 font-medium">Domain</th>
                            <th class="pb-2 font-medium">Typ</th>
                            <th class="pb-2 font-medium">DNS</th>
                            <th class="pb-2 font-medium">SSL / DKIM</th>
                            <th class="pb-2 font-medium">Ergebnis</th>
                            <th class="pb-2 font-medium">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach($domainResults as $d)
                            <tr>
                                <td class="py-2 font-mono font-semibold text-gray-900 dark:text-white">{{ $d['domain'] }}</td>
                                <td class="py-2"><x-filament::badge size="sm" color="gray">{{ $d['type'] }}</x-filament::badge></td>
                                <td class="py-2"><x-filament::badge size="sm" :color="$d['dns_ok'] ? 'success' : 'danger'">{{ $d['dns_ok'] ? 'OK' : 'Fehlt' }}</x-filament::badge></td>
                                <td class="py-2 text-gray-600 dark:text-gray-300">{{ $d['ssl_status'] }}</td>
                                <td class="py-2">
                                    <x-filament::badge size="sm" :color="$d['overall'] === 'ok' ? 'success' : ($d['overall'] === 'warn' ? 'warning' : 'danger')">
                                        {{ strtoupper($d['overall']) }}
                                    </x-filament::badge>
                                </td>
                                <td class="py-2 text-gray-500">{{ $d['note'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
</div>
