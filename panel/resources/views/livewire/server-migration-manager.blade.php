<div class="space-y-4">
    {{-- 1-Click Quick-Select Grid for Panels & Mail Servers --}}
    <div class="space-y-2">
        <div class="text-xs font-semibold text-gray-700 dark:text-gray-300">
            1-Klick Quell-Panel / Mailserver auswählen
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:8px;">
            @foreach($adapters as $key => $adapter)
                @if($adapter['category'] !== 'archive')
                    @php $selected = $sourceFormat === $key; @endphp
                    <button
                        type="button"
                        wire:click="selectAdapter('{{ $key }}')"
                        style="text-align:left;padding:10px 12px;border-radius:10px;border:1px solid {{ $selected ? 'rgb(var(--primary-500, 99 102 241))' : 'rgba(148,163,184,0.24)' }};background:{{ $selected ? 'rgba(99,102,241,0.08)' : 'transparent' }};cursor:pointer;transition:border-color 0.15s;"
                    >
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                            <span class="text-xs font-semibold">{{ $adapter['label'] }}</span>
                            @if($adapter['supports_api'])
                                <x-filament::badge size="sm" color="success">API + SSH</x-filament::badge>
                            @else
                                <x-filament::badge size="sm" color="gray">SSH</x-filament::badge>
                            @endif
                        </div>
                        <div class="text-gray-500 dark:text-gray-400 mt-1" style="font-size:11px;line-height:1.35;">
                            {{ $adapter['description'] }}
                        </div>
                    </button>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Connection Mode & Format Controls --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
        <div>
            <label class="block text-xs font-medium mb-1">Quell-Adapter / Format</label>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="sourceFormat">
                    @foreach($formats as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
        <div>
            <label class="block text-xs font-medium mb-1">Verbindungsmodus</label>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="connectionMode">
                    @if($activeAdapter['supports_api'])
                        <option value="api">Offizielle Panel-API (1-Klick Live-Import)</option>
                    @endif
                    <option value="remote_ssh">Remote SSH / rsync (Live-Server)</option>
                    <option value="local_path">Lokaler Pfad / Backup-Archiv</option>
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    </div>

    {{-- API Mode Inputs --}}
    @if($connectionMode === 'api')
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
            <div>
                <label class="block text-xs font-medium mb-1">Panel / Mailserver API-URL</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="url" wire:model="sourceApiUrl" placeholder="{{ $activeAdapter['api_placeholder'] ?: 'https://panel.example.org' }}" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">API-Key / Token / Zugangsdaten</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="password" wire:model="sourceSecret" placeholder="X-API-Key, ACCESS:SECRET oder user:pass" autocomplete="off" />
                </x-filament::input.wrapper>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
            <div>
                <label class="block text-xs font-medium mb-1">Optional: SSH-Host für Datei-/Maildir-Sync</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="sourceHost" placeholder="old-server.example.org (optional)" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Optional: SSH-Benutzer & Port</label>
                <div style="display:flex;gap:8px;">
                    <x-filament::input.wrapper style="flex:1;">
                        <x-filament::input type="text" wire:model="sourceUser" placeholder="root" />
                    </x-filament::input.wrapper>
                    <x-filament::input.wrapper style="width:90px;">
                        <x-filament::input type="number" wire:model="sourcePort" min="1" max="65535" />
                    </x-filament::input.wrapper>
                </div>
            </div>
        </div>
    @elseif($connectionMode === 'remote_ssh')
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;">
            <div>
                <label class="block text-xs font-medium mb-1">Remote-Server Host / IP</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="sourceHost" placeholder="198.51.100.10 oder alt.example.org" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">SSH-Benutzer & Port</label>
                <div style="display:flex;gap:8px;">
                    <x-filament::input.wrapper style="flex:1;">
                        <x-filament::input type="text" wire:model="sourceUser" placeholder="root" />
                    </x-filament::input.wrapper>
                    <x-filament::input.wrapper style="width:86px;">
                        <x-filament::input type="number" wire:model="sourcePort" min="1" max="65535" />
                    </x-filament::input.wrapper>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">SSH-Authentifizierung</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="sourceAuthType">
                        <option value="password">SSH-Passwort</option>
                        <option value="ssh_key">SSH Private Key (PEM/OpenSSH)</option>
                        <option value="none">Host-SSH-Key (ohne Secret)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Remote-Basispfad</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="sourcePath" placeholder="/" />
                </x-filament::input.wrapper>
            </div>
        </div>
        @if($sourceAuthType !== 'none')
            <div>
                <label class="block text-xs font-medium mb-1">
                    {{ $sourceAuthType === 'ssh_key' ? 'SSH Private Key (wird verschlüsselt übertragen & nach Sync gelöscht)' : 'SSH-Passwort (wird verschlüsselt gespeichert)' }}
                </label>
                <x-filament::input.wrapper>
                    <x-filament::input type="password" wire:model="sourceSecret" placeholder="{{ $sourceAuthType === 'ssh_key' ? '-----BEGIN OPENSSH PRIVATE KEY-----' : '••••••••••••' }}" autocomplete="off" />
                </x-filament::input.wrapper>
            </div>
        @endif
    @else
        <div>
            <label class="block text-xs font-medium mb-1">Lokaler Quellpfad / Backup-Archiv auf dem Server</label>
            <x-filament::input.wrapper>
                <x-filament::input type="text" wire:model="sourcePath" placeholder="/var/backup/migration.tar.gz" />
            </x-filament::input.wrapper>
        </div>
    @endif

    {{-- Component Toggles & Actions --}}
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px;" class="text-xs text-gray-700 dark:text-gray-300">
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importWeb" /> Websites</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importDb" /> Datenbanken</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importMail" /> Postfächer & E-Mails</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importDns" /> DNS-Zonen</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importSslDkim" /> SSL & DKIM</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;" class="font-semibold text-primary-600 dark:text-primary-400"><x-filament::input.checkbox wire:model="dryRun" /> Dry-Run (nur prüfen)</label>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            <x-filament::button size="sm" color="gray" outlined wire:click="analyzeSource">
                Quelle analysieren
            </x-filament::button>
            <x-filament::button size="sm" color="primary" wire:click="startMigration" wire:confirm="1-Klick Migrations-Job jetzt über rivocpd einreihen?">
                {{ $dryRun ? '1-Klick Dry-Run starten' : '1-Klick Migration starten' }}
            </x-filament::button>
        </div>
    </div>

    @if($previewPlan)
        <div style="padding:12px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);" class="text-xs space-y-1.5">
            <div class="font-semibold">Analyse-Ergebnis (<code>{{ $previewPlan['format'] }}</code> · <code>{{ $previewPlan['connection_mode'] }}</code>):</div>
            <div class="font-mono text-gray-600 dark:text-gray-400" style="font-size:11px;">
                Web-Roots: {{ $previewPlan['items']['web_roots'] }} · SQL-Dumps: {{ $previewPlan['items']['sql_dumps'] }} · Maildirs: {{ $previewPlan['items']['maildirs'] }} · DNS-Zonen: {{ $previewPlan['items']['dns_zones'] }}
            </div>
            @foreach($previewPlan['notes'] as $note)
                <div class="text-gray-500">• {{ $note }}</div>
            @endforeach
        </div>
    @endif

    @if($jobs->isNotEmpty())
        <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
            <div class="text-xs font-semibold text-gray-700 dark:text-gray-300">Migrations-Verlauf</div>
            @foreach($jobs as $job)
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                    <div class="space-y-0.5">
                        <div>
                            <span class="font-mono">{{ $job->source_api_url ?: ($job->source_host ? $job->source_host.':'.$job->source_path : $job->source_path) }}</span>
                            <span class="text-gray-500 ml-1">({{ $job->source_format }} · {{ $job->connection_mode ?? 'local_path' }}{{ $job->dry_run ? ', Dry-Run' : '' }})</span>
                        </div>
                        @if(! empty($job->summary))
                            <div class="text-gray-500" style="font-size:11px;">{{ $job->summary }}</div>
                        @endif
                    </div>
                    <x-filament::badge size="sm" :color="$job->status === 'completed' ? 'success' : ($job->status === 'failed' ? 'danger' : 'gray')">{{ $job->status }}</x-filament::badge>
                </div>
            @endforeach
        </div>
    @endif
</div>
