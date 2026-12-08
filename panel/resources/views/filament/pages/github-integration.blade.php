<x-filament-panels::page>
    <style>
        .rivo-gh-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
        .rivo-gh-card {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 16px;
            background: rgba(15, 23, 42, 0.02);
        }
        .dark .rivo-gh-card { background: rgba(15, 23, 42, 0.4); }
        .rivo-gh-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
        }
    </style>

    <div class="rivo-gh-tabs">
        <x-filament::button
            size="sm"
            :color="$activeTab === 'deployments' ? 'primary' : 'gray'"
            wire:click="$set('activeTab', 'deployments')"
        >
            Auto-Deploy Verknüpfungen ({{ count($deployments) }})
        </x-filament::button>
        <x-filament::button
            size="sm"
            :color="$activeTab === 'connections' ? 'primary' : 'gray'"
            wire:click="$set('activeTab', 'connections')"
        >
            GitHub-Konten &amp; Tokens ({{ count($connections) }})
        </x-filament::button>
        <x-filament::button
            size="sm"
            :color="$activeTab === 'deliveries' ? 'primary' : 'gray'"
            wire:click="$set('activeTab', 'deliveries')"
        >
            Webhook-Protokoll ({{ count($deliveries) }})
        </x-filament::button>
    </div>

    @if ($activeTab === 'deployments')
        <div class="space-y-4">
            <div class="rivo-gh-card space-y-3">
                <div>
                    <h3 class="text-sm font-semibold">Neue GitHub Auto-Deploy Verknüpfung (Docker &amp; Websites)</h3>
                    <p class="text-xs text-gray-500">Verknüpft ein privates oder öffentliches GitHub-Repository mit einem Docker-Stack oder einer Website inkl. 1-Klick-Webhook &amp; SSH Deploy Key.</p>
                </div>

                <div class="rivo-gh-grid">
                    <div>
                        <label class="block text-xs font-medium mb-1">GitHub-Konto (optional)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model="selectedConnectionId">
                                <option value="">Ohne API-Konto (nur Webhook)</option>
                                @foreach ($connections as $c)
                                    <option value="{{ $c['id'] }}">{{ $c['label'] }} (@{{ $c['github_login'] }})</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Ziel-Typ</label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="targetType">
                                <option value="docker_stack">Docker-Stack</option>
                                <option value="website">Website (Git-Deploy)</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Ziel auswählen</label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model="targetId">
                                <option value="">— Bitte wählen —</option>
                                @foreach ($targetType === 'docker_stack' ? $dockerStacks : $websites as $id => $label)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Repository (owner/repo)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" list="rivocp-gh-repos" wire:model="repoFullName" placeholder="org/mein-projekt" />
                        </x-filament::input.wrapper>
                        <datalist id="rivocp-gh-repos">
                            @foreach ($availableRepos as $r)
                                <option value="{{ $r['full_name'] }}">{{ $r['full_name'] }} ({{ $r['private'] ? 'Privat' : 'Öffentlich' }})</option>
                            @endforeach
                        </datalist>
                        @error('repoFullName') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Branch</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="branch" placeholder="main" />
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Build-Befehl (optional)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="buildCommand" placeholder="npm ci && npm run build" />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <x-filament::button size="sm" color="primary" wire:click="createDeployment">
                    Auto-Deploy Verknüpfung anlegen
                </x-filament::button>
            </div>

            <div class="rivo-gh-card space-y-3">
                <h3 class="text-sm font-semibold">Aktive GitHub-Verknüpfungen ({{ count($deployments) }})</h3>
                @if (empty($deployments))
                    <p class="text-xs text-gray-500">Noch keine GitHub-Repositories verknüpft.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($deployments as $d)
                            <div style="border:1px solid rgba(148,163,184,0.22);border-radius:10px;padding:12px;display:flex;flex-direction:column;gap:8px;">
                                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;">
                                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                                        <span class="font-semibold text-sm">{{ $d['repo_full_name'] }}</span>
                                        <x-filament::badge color="info" size="sm">{{ $d['branch'] }}</x-filament::badge>
                                        <x-filament::badge color="gray" size="sm">{{ $d['target_type'] === 'docker_stack' ? 'Docker' : 'Website' }}: {{ $d['target_label'] }}</x-filament::badge>
                                        @if ($d['github_hook_id'])
                                            <x-filament::badge color="success" size="sm">Webhook #{{ $d['github_hook_id'] }}</x-filament::badge>
                                        @endif
                                        @if ($d['has_deploy_key'])
                                            <x-filament::badge color="success" size="sm">SSH Deploy Key</x-filament::badge>
                                        @endif
                                    </div>
                                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                        <x-filament::button size="xs" color="primary" wire:click="triggerManualDeploy({{ $d['id'] }})">
                                            Jetzt deployen
                                        </x-filament::button>
                                        @if ($d['connection_id'] && ! $d['github_hook_id'])
                                            <x-filament::button size="xs" color="info" wire:click="registerWebhookOnGitHub({{ $d['id'] }})">
                                                Webhook in GitHub anlegen
                                            </x-filament::button>
                                        @endif
                                        <x-filament::button size="xs" color="gray" wire:click="provisionDeployKey({{ $d['id'] }})">
                                            SSH Deploy Key
                                        </x-filament::button>
                                        <x-filament::button size="xs" color="danger" wire:click="deleteDeployment({{ $d['id'] }})">
                                            Löschen
                                        </x-filament::button>
                                    </div>
                                </div>
                                <div class="text-xs text-gray-500 font-mono">
                                    Webhook-URL: {{ $d['webhook_url'] }} · Status: {{ $d['last_status'] }} @if($d['last_commit_sha']) · Commit: {{ $d['last_commit_sha'] }} @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @elseif ($activeTab === 'connections')
        <div class="space-y-4">
            <div class="rivo-gh-card space-y-3">
                <div>
                    <h3 class="text-sm font-semibold">GitHub-Konto verbinden (Personal Access Token)</h3>
                    <p class="text-xs text-gray-500">Nutze einen Fine-Grained PAT (Rechte: <code>Metadata: Read</code>, <code>Webhooks: Write</code>, <code>Deploy keys: Write</code>). Der Token wird AES-256 verschlüsselt gespeichert.</p>
                </div>
                <div class="rivo-gh-grid">
                    <div>
                        <label class="block text-xs font-medium mb-1">Bezeichnung</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="connLabel" placeholder="Hauptkonto / Organisation" />
                        </x-filament::input.wrapper>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">GitHub Token (PAT)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="password" autocomplete="new-password" wire:model="connToken" placeholder="github_pat_..." />
                        </x-filament::input.wrapper>
                    </div>
                </div>
                <x-filament::button size="sm" color="primary" wire:click="connectAccount">
                    Verbindung prüfen &amp; Repos laden
                </x-filament::button>
            </div>

            <div class="rivo-gh-card">
                <h3 class="text-sm font-semibold mb-2">Verbundene GitHub-Konten ({{ count($connections) }})</h3>
                @if (empty($connections))
                    <p class="text-xs text-gray-500">Noch kein GitHub-Konto verbunden.</p>
                @else
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10">
                                <th class="py-2 pr-3">Bezeichnung</th>
                                <th class="py-2 pr-3">GitHub Account</th>
                                <th class="py-2 pr-3">Repos</th>
                                <th class="py-2 pr-3">Letzter Sync</th>
                                <th class="py-2 text-right">Aktionen</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($connections as $c)
                                <tr class="border-b border-gray-100 dark:border-white/5">
                                    <td class="py-2 pr-3 font-semibold">{{ $c['label'] }}</td>
                                    <td class="py-2 pr-3 font-mono">@{{ $c['github_login'] }}</td>
                                    <td class="py-2 pr-3">{{ $c['repo_count'] }}</td>
                                    <td class="py-2 pr-3 text-gray-500">{{ $c['last_synced_at'] }}</td>
                                    <td class="py-2 text-right" style="display:flex;gap:6px;justify-content:flex-end;">
                                        <x-filament::button size="xs" color="gray" wire:click="syncConnection({{ $c['id'] }})">Sync</x-filament::button>
                                        <x-filament::button size="xs" color="danger" wire:click="deleteConnection({{ $c['id'] }})">Entfernen</x-filament::button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    @else
        <div class="rivo-gh-card">
            <h3 class="text-sm font-semibold mb-2">Eingehende GitHub Webhook-Deliveries ({{ count($deliveries) }})</h3>
            @if (empty($deliveries))
                <p class="text-xs text-gray-500">Noch keine GitHub-Webhooks empfangen.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10">
                                <th class="py-2 pr-3">Event</th>
                                <th class="py-2 pr-3">Repository</th>
                                <th class="py-2 pr-3">Branch / Commit</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 pr-3">Hinweis</th>
                                <th class="py-2">Zeitpunkt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deliveries as $del)
                                @php
                                    $col = match ($del['status']) {
                                        'queued', 'ok' => 'success',
                                        'rejected' => 'danger',
                                        default => 'warning',
                                    };
                                @endphp
                                <tr class="border-b border-gray-100 dark:border-white/5">
                                    <td class="py-2 pr-3 font-mono">{{ $del['event_name'] }}</td>
                                    <td class="py-2 pr-3 font-semibold">{{ $del['repo_full_name'] }}</td>
                                    <td class="py-2 pr-3 font-mono">{{ $del['branch'] }} @if($del['commit_sha']) ({{ $del['commit_sha'] }}) @endif</td>
                                    <td class="py-2 pr-3"><x-filament::badge :color="$col" size="sm">{{ $del['status'] }}</x-filament::badge></td>
                                    <td class="py-2 pr-3 text-gray-500">{{ $del['message'] }}</td>
                                    <td class="py-2 text-gray-500">{{ $del['created_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>
