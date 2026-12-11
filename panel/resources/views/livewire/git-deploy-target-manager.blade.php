<div class="space-y-4">
    <style>
        .rivo-gdt-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 12px;
        }
    </style>

    @if (empty($connections))
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
            <div class="text-xs text-gray-500">
                @if ($isAdmin)
                    Kein GitHub-Konto verknüpft. Verbinde zuerst ein GitHub-Konto, um Repositories automatisch zu deployen.
                @else
                    Es ist aktuell noch kein GitHub-Konto im Panel verknüpft. Bitte wende dich an den Administrator.
                @endif
            </div>
            @if ($isAdmin && $settingsUrl)
                <x-filament::button tag="a" :href="$settingsUrl" size="sm" color="primary" icon="heroicon-m-link">
                    GitHub-Konto verknüpfen
                </x-filament::button>
            @endif
        </div>
    @else
        <div class="space-y-3">
            @if ($githubHookId || $deployKeyPublic !== '')
                <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                    @if ($githubHookId)
                        <x-filament::badge color="success" size="sm">Webhook #{{ $githubHookId }}</x-filament::badge>
                    @endif
                    @if ($deployKeyPublic !== '')
                        <x-filament::badge color="success" size="sm">SSH Deploy Key</x-filament::badge>
                    @endif
                </div>
            @endif

            <div class="rivo-gdt-grid">
                <div>
                    <label class="block text-xs font-medium mb-1">GitHub-Konto</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="connectionId">
                            @foreach ($connections as $c)
                                <option value="{{ $c['id'] }}">{{ $c['label'] }} (@{{ $c['github_login'] }})</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    @error('connectionId') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                </div>

            <div>
                <label class="block text-xs font-medium mb-1">Repository (owner/repo)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" list="rivocp-repos-{{ $targetType }}-{{ $targetId }}" wire:model="repoFullName" placeholder="org/projekt" />
                </x-filament::input.wrapper>
                <datalist id="rivocp-repos-{{ $targetType }}-{{ $targetId }}">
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
                <label class="block text-xs font-medium mb-1">{{ $targetType === 'docker_stack' ? 'Compose-Pfad (optional)' : 'Build-Befehl (optional)' }}</label>
                <x-filament::input.wrapper>
                    @if ($targetType === 'docker_stack')
                        <x-filament::input type="text" wire:model="deployPath" placeholder="compose.yaml" />
                    @else
                        <x-filament::input type="text" wire:model="buildCommand" placeholder="npm ci && npm run build" />
                    @endif
                </x-filament::input.wrapper>
            </div>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <x-filament::button size="sm" color="primary" wire:click="saveBinding">
                    Verknüpfung speichern
                </x-filament::button>
                @if ($deploymentId)
                    <x-filament::button size="sm" color="success" wire:click="deployNow">
                        Jetzt deployen
                    </x-filament::button>
                    @if ($connectionId !== '' && ! $githubHookId)
                        <x-filament::button size="sm" color="info" wire:click="registerWebhook">
                            Webhook in GitHub anlegen
                        </x-filament::button>
                    @endif
                    <x-filament::button size="sm" color="gray" wire:click="provisionDeployKey">
                        SSH Deploy Key generieren
                    </x-filament::button>
                @endif
            </div>
            <span class="text-xs text-gray-500">
                GitHub-Konten &amp; Tokens: <strong>System → Panel-Einstellungen → Git</strong>
            </span>
        </div>

        @if ($webhookUrl !== '')
            <div class="text-xs text-gray-500 font-mono">
                Webhook-URL: {{ $webhookUrl }} · Status: {{ $lastStatus }} @if($lastCommitSha) · Commit: {{ $lastCommitSha }} @endif
            </div>
        @endif
        </div>
    @endif

    @if (! empty($deliveries))
        <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;">
            <h4 class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Letzte Git-Webhook-Ereignisse ({{ count($deliveries) }})</h4>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="py-2 pr-3">Event</th>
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
