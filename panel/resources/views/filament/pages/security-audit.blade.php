<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <x-filament::section>
            <div class="text-xs uppercase tracking-wide text-gray-500">{{ \App\Support\RivoLang::label('Lynis-Härtungs-Score', 'Lynis Hardening Score') }}</div>
            <div class="mt-1 text-2xl font-bold text-emerald-500">
                {{ $this->latestLynis?->score !== null ? $this->latestLynis->score . ' / 100' : '—' }}
            </div>
            <div class="text-xs text-gray-400 mt-1">Linux CIS &amp; System-Hardening</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs uppercase tracking-wide text-gray-500">{{ \App\Support\RivoLang::label('Trivy-CVEs (Kritisch / Hoch)', 'Trivy CVEs (Critical / High)') }}</div>
            <div class="mt-1 text-2xl font-bold {{ (($this->latestTrivy?->critical_count ?? 0) > 0) ? 'text-rose-500' : 'text-emerald-500' }}">
                {{ $this->latestTrivy ? ($this->latestTrivy->critical_count . ' / ' . $this->latestTrivy->high_count) : '—' }}
            </div>
            <div class="text-xs text-gray-400 mt-1">OS, Docker, Composer &amp; npm</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs uppercase tracking-wide text-gray-500">{{ \App\Support\RivoLang::label('TLS-Bewertung (testssl.sh)', 'TLS Grade (testssl.sh)') }}</div>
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
                            <th class="py-2 pr-3">{{ \App\Support\RivoLang::label('Score / Note', 'Score / Grade') }}</th>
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
                                        {{ match ($st) {
                                            'completed', 'ok' => \App\Support\RivoLang::label('Abgeschlossen', 'Completed'),
                                            'failed', 'error' => \App\Support\RivoLang::label('Fehlgeschlagen', 'Failed'),
                                            'running' => \App\Support\RivoLang::label('Läuft', 'Running'),
                                            default => \App\Support\RivoLang::label('Ausstehend', 'Pending'),
                                        } }}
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
                {{ \App\Support\RivoLang::label('Befunde', 'Findings') }} {{ $this->selectedAudit ? '(Audit #' . $this->selectedAudit->id . ' · ' . strtoupper($this->selectedAudit->scanner) . ')' : '' }}
            </x-slot>
            @if ($this->selectedAudit)
                <p class="text-sm text-gray-500 mb-3 break-words">{{ $this->selectedAudit->summary ?: 'Wartet auf rivocpd-Ergebnisse…' }}</p>
                @php
                    $findings = $this->selectedFindings;
                @endphp
                @if (($this->selectedAudit->critical_count ?? 0) > 0)
                    <div class="mb-3 rounded-lg border-2 border-red-500 bg-red-50 p-3 text-sm font-semibold text-red-900 dark:border-red-500/70 dark:bg-red-950/50 dark:text-red-200">
                        ⚠️ {{ $this->selectedAudit->critical_count }} KRITISCHE(S) PROBLEM(E) GEFUNDEN — SOFORT BEHEBEN!
                    </div>
                @endif
                @if (count($findings) > 0)
                    <ul class="space-y-2.5 max-h-96 overflow-y-auto text-sm pr-1">
                        @foreach ($findings as $f)
                            @php
                                $sev = strtolower((string) ($f['severity'] ?? 'info'));
                                $badgeColor = match ($sev) {
                                    'critical', 'high' => 'danger',
                                    'medium', 'warn', 'warning' => 'warning',
                                    default => 'gray',
                                };
                                $cardStyle = match ($sev) {
                                    'critical' => 'border-l-4 border-l-red-600 border-red-300 bg-red-50/70 dark:border-red-500/40 dark:bg-red-950/30',
                                    'high' => 'border-l-4 border-l-orange-500 border-orange-300 bg-orange-50/60 dark:border-orange-500/40 dark:bg-orange-950/25',
                                    'medium', 'warn', 'warning' => 'border-l-4 border-l-amber-500 border-amber-200 bg-amber-50/50 dark:border-amber-500/30 dark:bg-amber-950/20',
                                    default => 'border-zinc-200 dark:border-zinc-800',
                                };
                                $btnColor = match ($sev) {
                                    'critical' => 'danger',
                                    'high' => 'warning',
                                    default => 'gray',
                                };
                            @endphp
                            <li class="p-3 rounded-lg border {{ $cardStyle }}">
                                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem;">
                                    <div style="display: flex; align-items: flex-start; gap: 0.5rem; flex: 1; min-width: 0;">
                                        <x-filament::badge :color="$badgeColor" size="sm" class="shrink-0 mt-0.5">
                                            {{ match ($sev) {
                                                'critical' => \App\Support\RivoLang::label('KRITISCH', 'CRITICAL'),
                                                'high' => \App\Support\RivoLang::label('HOCH', 'HIGH'),
                                                'medium', 'warn', 'warning' => \App\Support\RivoLang::label('MITTEL', 'MEDIUM'),
                                                'low' => \App\Support\RivoLang::label('NIEDRIG', 'LOW'),
                                                default => strtoupper($sev),
                                            } }}
                                        </x-filament::badge>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-zinc-900 dark:text-white">{{ $f['title'] ?? $f['id'] ?? 'Finding' }}</div>
                                            @if (!empty($f['detail']))
                                                <div class="font-mono text-xs text-zinc-600 dark:text-zinc-300 mt-1 break-all">{{ $f['detail'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @if (!empty($f['fix_url']))
                                        <div style="flex-shrink: 0;">
                                            <x-filament::button
                                                tag="a"
                                                :href="$f['fix_url']"
                                                size="xs"
                                                :color="$btnColor"
                                                icon="heroicon-o-wrench-screwdriver"
                                            >
                                                {{ $f['fix_label'] ?? \App\Support\RivoLang::label('Beheben', 'Fix') }}
                                            </x-filament::button>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/60 p-3 text-sm font-medium text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-950/30 dark:text-emerald-200">
                        ✓ {{ \App\Support\RivoLang::label('Keine offenen Befunde in diesem Durchlauf.', 'No open findings in this audit run.') }}
                    </div>
                @endif
            @else
                <p class="text-sm text-gray-400">Wähle ein Audit aus der Liste oder starte oben einen neuen Scan.</p>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
