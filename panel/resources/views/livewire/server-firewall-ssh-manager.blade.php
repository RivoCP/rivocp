<div class="space-y-5">
    {{-- UFW Firewall Rules --}}
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Firewall-Regeln (UFW / nftables)</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">Verwalte eingehende Ports und IP-Freigaben direkt über <code>rivocpd</code>.</p>
            </div>
            <x-filament::badge :color="$fw['active'] ? 'success' : 'warning'">
                {{ $fw['active'] ? 'UFW Aktiv' : 'UFW Inaktiv / Unbekannt' }}
            </x-filament::badge>
        </div>

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-5 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Port / Bereich</label>
                <input type="text" wire:model="newPort" placeholder="z. B. 443" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Protokoll</label>
                <select wire:model="newProto" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-2.5 py-1.5 text-xs">
                    <option value="tcp">TCP</option>
                    <option value="udp">UDP</option>
                    <option value="any">TCP + UDP</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Aktion</label>
                <select wire:model="newAction" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-2.5 py-1.5 text-xs">
                    <option value="allow">Erlauben (ALLOW)</option>
                    <option value="limit">Rate-Limit (LIMIT)</option>
                    <option value="deny">Blockieren (DENY)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Quell-IP (optional)</label>
                <input type="text" wire:model="newSource" placeholder="Anywhere / CIDR" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <x-filament::button size="sm" color="success" wire:click="addFirewallRule" class="w-full">
                    Regel hinzufügen
                </x-filament::button>
            </div>
        </div>

        @if(count($fw['rules']) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                            <th class="pb-2 font-medium">#</th>
                            <th class="pb-2 font-medium">Ziel / Port</th>
                            <th class="pb-2 font-medium">Aktion</th>
                            <th class="pb-2 font-medium">Quelle</th>
                            <th class="pb-2 font-medium text-right">Entfernen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach($fw['rules'] as $r)
                            <tr>
                                <td class="py-1.5 font-mono text-gray-400">{{ $r['num'] }}</td>
                                <td class="py-1.5 font-mono font-semibold text-gray-900 dark:text-white">{{ $r['to'] }}</td>
                                <td class="py-1.5">
                                    <x-filament::badge :color="str_contains($r['action'], 'DENY') || str_contains($r['action'], 'REJECT') ? 'danger' : 'success'">
                                        {{ $r['action'] }}
                                    </x-filament::badge>
                                </td>
                                <td class="py-1.5 font-mono text-gray-600 dark:text-gray-300">{{ $r['from'] }}</td>
                                <td class="py-1.5 text-right">
                                    <x-filament::button size="xs" color="danger" outlined wire:click="deleteFirewallRule({{ $r['num'] }})" wire:confirm="Firewall-Regel #{{ $r['num'] }} ({{ $r['to'] }}) löschen?">
                                        Löschen
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- SSH Hardening & Authorized Keys --}}
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">SSH-Hardening &amp; Public Keys</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">Aktueller SSH-Port: <code>{{ $ssh['port'] }}</code> · Fehlgeschlagene Logins (24h): <code>{{ $ssh['failed_24h'] }}</code></p>
            </div>
            <x-filament::badge :color="$ssh['password_auth'] === 'no' ? 'success' : 'warning'">
                {{ $ssh['password_auth'] === 'no' ? 'Key-Only aktiv' : 'Passwort-Login erlaubt' }}
            </x-filament::badge>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 items-center">
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">SSH-Port</label>
                <input type="number" wire:model="sshPort" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer pt-4">
                <input type="checkbox" wire:model="disablePasswordAuth" class="rounded border-gray-300 text-primary-600" />
                <span>Passwort-Login deaktivieren (nur SSH-Key)</span>
            </label>
            <label class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer pt-4">
                <input type="checkbox" wire:model="rootKeyOnly" class="rounded border-gray-300 text-primary-600" />
                <span>Root-Login nur per SSH-Key</span>
            </label>
        </div>

        <div>
            <x-filament::button size="sm" color="warning" wire:click="applySshHardening" wire:confirm="SSH-Konfiguration anwenden und sshd neu laden? Stelle sicher, dass dein SSH-Key hinterlegt ist!">
                SSH-Hardening anwenden
            </x-filament::button>
        </div>

        <div class="border-t border-gray-100 dark:border-white/5 pt-3 space-y-2">
            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">SSH Public Key zu <code>authorized_keys</code> hinzufügen</label>
            <div class="flex flex-wrap gap-2">
                <input type="text" wire:model="newSshKey" placeholder="ssh-ed25519 AAAA... user@host" class="flex-1 min-w-[240px] rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
                <x-filament::button size="sm" color="gray" wire:click="addSshPublicKey">
                    Key hinzufügen
                </x-filament::button>
            </div>
        </div>
    </div>
</div>
