<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <x-filament::section>
            <div class="text-xs uppercase tracking-wide text-gray-500">Lynis Hardening Score</div>
            <div class="mt-1 text-2xl font-bold text-emerald-500">
                {{ $this->latestLynis?->score !== null ? $this->latestLynis->score . ' / 100' : '—' }}
            </div>
            <div class="text-xs text-gray-400 mt-1">Linux CIS &amp; System-Hardening</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs uppercase tracking-wide text-gray-500">Trivy CVEs (Critical / High)</div>
            <div class="mt-1 text-2xl font-bold {{ (($this->latestTrivy?->critical_count ?? 0) > 0) ? 'text-rose-500' : 'text-emerald-500' }}">
                {{ $this->latestTrivy ? ($this->latestTrivy->critical_count . ' / ' . $this->latestTrivy->high_count) : '—' }}
            </div>
            <div class="text-xs text-gray-400 mt-1">OS, Docker, Composer &amp; npm</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs uppercase tracking-wide text-gray-500">TLS Grade (testssl.sh)</div>
            <div class="mt-1 text-2xl font-bold text-sky-500">
                {{ $this->latestTls?->grade ?: '—' }}
            </div>
            <div class="text-xs text-gray-400 mt-1">HTTPS, HSTS, MTA-STS &amp; Ciphers</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs uppercase tracking-wide text-gray-500">Audits gesamt</div>
            <div class="mt-1 text-2xl font-bold">
                {{ $this->recentAudits->count() }}
            </div>
            <div class="text-xs text-gray-400 mt-1">Letzte 20 Durchläufe</div>
        </x-filament::section>
    </div>

    <x-filament::section class="mb-6">
        <x-slot name="heading">{{ \App\Support\RivoLang::label('1-Klick Sicherheits-Audit starten', 'Start 1-Click Security Audit') }}</x-slot>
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
                <label class="block text-sm font-medium mb-1.5 text-gray-700 dark:text-gray-200">Ziel-Domain für testssl.sh (optional)</label>
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="text"
                        wire:model="targetDomain"
                        placeholder="le-wi.xyz"
                    />
                </x-filament::input.wrapper>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-filament::button wire:click="triggerAudit('all')" icon="heroicon-o-shield-check">
                Vollständiges Audit (Alle 3)
            </x-filament::button>
            <x-filament::button color="info" wire:click="triggerAudit('lynis')" icon="heroicon-o-server-stack">
                Lynis Hardening
            </x-filament::button>
            <x-filament::button color="warning" wire:click="triggerAudit('trivy')" icon="heroicon-o-bug-ant">
                Trivy CVE-Scan
            </x-filament::button>
            <x-filament::button color="gray" wire:click="triggerAudit('testssl')" icon="heroicon-o-lock-closed">
                testssl.sh TLS-Check
            </x-filament::button>
            <x-filament::button color="success" wire:click="triggerAudit('mail')" icon="heroicon-o-envelope">
                Mail-Audit (DKIM · SPF · DMARC · MX)
            </x-filament::button>
        </div>
    </x-filament::section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-filament::section class="min-w-0">
            <x-slot name="heading">
                <div class="flex items-center justify-between gap-2">
                    <span>Audit-Verlauf</span>
                    <x-filament::button type="button" size="xs" color="danger" wire:click="clearFailedAudits" icon="heroicon-o-trash">
                        Fehler löschen
                    </x-filament::button>
                </div>
            </x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-gray-500 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-2 pr-3">#</th>
                            <th class="py-2 pr-3">Scanner</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3">Score / Grade</th>
                            <th class="py-2 pr-2">C / H / M</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($this->recentAudits as $audit)
                            @php
                                $st = strtolower((string) $audit->status);
                                $stColor = match ($st) {
                                    'completed', 'ok' => 'success',
                                    'failed', 'error' => 'danger',
                                    default => 'warning',
                                };
                            @endphp
                            <tr wire:click="selectAudit({{ $audit->id }})" class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="py-2 pr-3 font-mono">#{{ $audit->id }}</td>
                                <td class="py-2 pr-3 font-medium">{{ strtoupper($audit->scanner) }}</td>
                                <td class="py-2 pr-3">
                                    <x-filament::badge :color="$stColor">
                                        {{ $audit->status }}
                                    </x-filament::badge>
                                </td>
                                <td class="py-2 pr-3">
                                    {{ $audit->score !== null ? $audit->score . '/100' : '' }}
                                    {{ $audit->grade ? ' (' . $audit->grade . ')' : '' }}
                                </td>
                                <td class="py-2 pr-2 font-mono text-xs">
                                    {{ $audit->critical_count }} / {{ $audit->high_count }} / {{ $audit->medium_count }}
                                </td>
                                <td class="py-2 text-right">
                                    <button
                                        type="button"
                                        wire:click.stop="deleteAudit({{ $audit->id }})"
                                        title="Audit löschen"
                                        class="rounded p-1 text-gray-400 hover:text-rose-600 transition"
                                    >
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-gray-400">Noch keine Audits ausgeführt.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section class="min-w-0">
            <x-slot name="heading">
                Findings {{ $this->selectedAudit ? '(Audit #' . $this->selectedAudit->id . ' · ' . strtoupper($this->selectedAudit->scanner) . ')' : '' }}
            </x-slot>
            @if ($this->selectedAudit)
                <p class="text-sm text-gray-500 mb-3 break-words">{{ $this->selectedAudit->summary ?: 'Wartet auf rivocpd-Ergebnisse…' }}</p>
                @php($findings = $this->selectedAudit->parsedFindings())
                @if (count($findings) > 0)
                    <ul class="space-y-2 max-h-96 overflow-y-auto text-sm">
                        @foreach ($findings as $f)
                            <li class="p-2 rounded-lg border border-gray-200 dark:border-gray-700">
                                <span class="font-semibold uppercase text-xs mr-2">[{{ $f['severity'] ?? 'info' }}]</span>
                                <span class="font-medium">{{ $f['title'] ?? $f['id'] ?? 'Finding' }}</span>
                                @if (!empty($f['detail']))
                                    <div class="text-xs text-gray-500 mt-1">{{ $f['detail'] }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-gray-400">Keine offenen Findings in diesem Durchlauf.</p>
                @endif
            @else
                <p class="text-sm text-gray-400">Wähle ein Audit aus der Liste oder starte oben einen neuen Scan.</p>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
