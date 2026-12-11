<div class="space-y-5">
    {{-- UFW Firewall Rules --}}
    <div class="space-y-4">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Firewall-Regeln (UFW / nftables)</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">Verwalte eingehende Ports und IP-Freigaben direkt über <code>rivocpd</code>.</p>
            </div>
            <x-filament::badge :color="$fw['active'] ? 'success' : 'warning'">
                {{ $fw['active'] ? 'UFW Aktiv' : 'UFW Inaktiv / Unbekannt' }}
            </x-filament::badge>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;align-items:end;">
            <div>
                <label class="block text-xs font-medium mb-1">Port / Bereich</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="newPort" placeholder="z. B. 443" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Protokoll</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="newProto">
                        <option value="tcp">TCP</option>
                        <option value="udp">UDP</option>
                        <option value="any">TCP + UDP</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Aktion</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="newAction">
                        <option value="allow">Erlauben (ALLOW)</option>
                        <option value="limit">Rate-Limit (LIMIT)</option>
                        <option value="deny">Blockieren (DENY)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Quell-IP (optional)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="newSource" placeholder="Anywhere / CIDR" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <x-filament::button size="sm" color="primary" wire:click="addFirewallRule">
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
                                    <x-filament::badge size="sm" :color="str_contains($r['action'], 'DENY') || str_contains($r['action'], 'REJECT') ? 'danger' : 'success'">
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
    <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:16px;" class="space-y-4">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">SSH-Hardening &amp; Public Keys</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400">Aktueller SSH-Port: <code>{{ $ssh['port'] }}</code> · Fehlgeschlagene Logins (24h): <code>{{ $ssh['failed_24h'] }}</code></p>
            </div>
            <x-filament::badge :color="$ssh['password_auth'] === 'no' ? 'success' : 'warning'">
                {{ $ssh['password_auth'] === 'no' ? 'Key-Only aktiv' : 'Passwort-Login erlaubt' }}
            </x-filament::badge>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:16px;">
            <div style="width:140px;">
                <label class="block text-xs font-medium mb-1">SSH-Port</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="sshPort" />
                </x-filament::input.wrapper>
            </div>
            <label style="display:inline-flex;align-items:center;gap:8px;padding-bottom:8px;cursor:pointer;" class="text-xs text-gray-700 dark:text-gray-300">
                <x-filament::input.checkbox wire:model="disablePasswordAuth" />
                <span>Passwort-Login deaktivieren (nur SSH-Key)</span>
            </label>
            <label style="display:inline-flex;align-items:center;gap:8px;padding-bottom:8px;cursor:pointer;" class="text-xs text-gray-700 dark:text-gray-300">
                <x-filament::input.checkbox wire:model="rootKeyOnly" />
                <span>Root-Login nur per SSH-Key</span>
            </label>
            <div style="margin-left:auto;padding-bottom:2px;">
                <x-filament::button size="sm" color="warning" wire:click="applySshHardening" wire:confirm="SSH-Konfiguration anwenden und sshd neu laden? Stelle sicher, dass dein SSH-Key hinterlegt ist!">
                    SSH-Hardening anwenden
                </x-filament::button>
            </div>
        </div>

        <div style="border-top:1px solid rgba(148,163,184,0.15);padding-top:12px;" class="space-y-2">
            <label class="block text-xs font-medium">SSH Public Key zu <code>authorized_keys</code> hinzufügen</label>
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                <div style="flex:1 1 260px;">
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="newSshKey" placeholder="ssh-ed25519 AAAA... user@host" />
                    </x-filament::input.wrapper>
                </div>
                <x-filament::button size="sm" color="gray" wire:click="addSshPublicKey">
                    Key hinzufügen
                </x-filament::button>
            </div>
        </div>
    </div>
</div>
