<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-filament::tabs>
            <x-filament::tabs.item :active="$diagTab === 'config'" wire:click="$set('diagTab', 'config')" icon="heroicon-o-shield-check">
                Server-Konfigurationscheck
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="$diagTab === 'domains'" wire:click="$set('diagTab', 'domains')" icon="heroicon-o-globe-alt" :badge="count($domainResults) ?: null">
                Massen-Domain-Validierung
            </x-filament::tabs.item>
        </x-filament::tabs>

        <div class="flex items-center gap-2">
            <x-filament::button size="sm" color="primary" wire:click="runSelfCheck" icon="heroicon-m-arrow-path">
                Server prüfen
            </x-filament::button>
            <x-filament::button size="sm" color="gray" wire:click="runDomainValidation" icon="heroicon-m-check-badge">
                Alle Domains validieren
            </x-filament::button>
        </div>
    </div>

    @if($diagTab === 'config')
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            @foreach($serverChecks as $c)
                <div class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-3.5 text-xs">
                    <div>
                        <div class="font-semibold text-gray-900 dark:text-white">{{ $c['check'] }}</div>
                        <div class="mt-0.5 text-gray-600 dark:text-gray-300">{{ $c['detail'] }}</div>
                        @if(! empty($c['hint']))
                            <div class="mt-1 font-mono text-[11px] text-amber-600 dark:text-amber-400">Hinweis: {{ $c['hint'] }}</div>
                        @endif
                    </div>
                    <x-filament::badge :color="$c['status'] === 'ok' ? 'success' : ($c['status'] === 'warn' ? 'warning' : 'danger')">
                        {{ $c['status'] === 'ok' ? 'OK' : ($c['status'] === 'warn' ? 'Warnung' : 'Fehler') }}
                    </x-filament::badge>
                </div>
            @endforeach
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4">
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
                                <td class="py-2"><x-filament::badge color="gray">{{ $d['type'] }}</x-filament::badge></td>
                                <td class="py-2"><x-filament::badge :color="$d['dns_ok'] ? 'success' : 'danger'">{{ $d['dns_ok'] ? 'OK' : 'Fehlt' }}</x-filament::badge></td>
                                <td class="py-2 text-gray-600 dark:text-gray-300">{{ $d['ssl_status'] }}</td>
                                <td class="py-2">
                                    <x-filament::badge :color="$d['overall'] === 'ok' ? 'success' : ($d['overall'] === 'warn' ? 'warning' : 'danger')">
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
