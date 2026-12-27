<div class="space-y-4">
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
        <x-filament::button
            size="sm"
            :color="$activeTool === 'app_passwords' ? 'primary' : 'gray'"
            :outlined="$activeTool !== 'app_passwords'"
            icon="heroicon-o-key"
            wire:click="$set('activeTool', 'app_passwords')"
        >
            App-Passwörter
            @if($appPasswords->count() > 0)
                ({{ $appPasswords->count() }})
            @endif
        </x-filament::button>
        <x-filament::button
            size="sm"
            :color="$activeTool === 'temp_aliases' ? 'primary' : 'gray'"
            :outlined="$activeTool !== 'temp_aliases'"
            icon="heroicon-o-clock"
            wire:click="$set('activeTool', 'temp_aliases')"
        >
            Temp-Aliasse
            @if($tempAliases->count() > 0)
                ({{ $tempAliases->count() }})
            @endif
        </x-filament::button>
        <x-filament::button
            size="sm"
            :color="$activeTool === 'quarantine' ? 'primary' : 'gray'"
            :outlined="$activeTool !== 'quarantine'"
            icon="heroicon-o-shield-exclamation"
            wire:click="$set('activeTool', 'quarantine')"
        >
            Spam-Quarantäne
            @if($quarantine->count() > 0)
                ({{ $quarantine->count() }})
            @endif
        </x-filament::button>
        <x-filament::button
            size="sm"
            :color="$activeTool === 'imap_sync' ? 'primary' : 'gray'"
            :outlined="$activeTool !== 'imap_sync'"
            icon="heroicon-o-arrows-right-left"
            wire:click="$set('activeTool', 'imap_sync')"
        >
            IMAP-Sync
            @if($syncJobs->count() > 0)
                ({{ $syncJobs->count() }})
            @endif
        </x-filament::button>
    </div>

    {{-- 1. App Passwords --}}
    @if ($activeTool === 'app_passwords')
        <div class="space-y-4">
            @if ($generatedAppPassword)
                <div style="padding:12px 14px;border-radius:10px;border:1px solid rgba(16,185,129,0.45);background:rgba(16,185,129,0.08);" class="text-xs space-y-1">
                    <div class="font-semibold text-emerald-700 dark:text-emerald-300">Neues App-Passwort (wird nur einmal angezeigt):</div>
                    <div class="font-mono text-sm font-bold select-all text-gray-900 dark:text-white">{{ $generatedAppPassword }}</div>
                </div>
            @endif

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;align-items:end;">
                <div>
                    <label class="block text-xs font-medium mb-1">Postfach</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="appPwEmail">
                            <option value="">— Postfach wählen —</option>
                            @foreach ($mailboxes as $mb)
                                <option value="{{ $mb }}">{{ $mb }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Gerät / Anwendung</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="appPwLabel" placeholder="z. B. iPhone Mail, Thunderbird" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Berechtigungen</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="appPwScopes">
                            <option value="imap,smtp,webmail">IMAP + SMTP + Webmail</option>
                            <option value="imap,smtp">Nur IMAP + SMTP</option>
                            <option value="smtp">Nur SMTP (Versand)</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <x-filament::button size="sm" color="primary" icon="heroicon-m-key" wire:click="createAppPassword">
                        App-Passwort erzeugen
                    </x-filament::button>
                </div>
            </div>

            @if ($appPasswords->isNotEmpty())
                <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
                    @foreach ($appPasswords as $ap)
                        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                            <div>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $ap->label }}</span>
                                <span class="font-mono text-gray-500 ml-2">{{ $ap->email }}</span>
                                <x-filament::badge size="sm" color="gray" class="ml-2">{{ $ap->scopes }}</x-filament::badge>
                            </div>
                            <x-filament::button size="xs" color="danger" outlined wire:click="revokeAppPassword({{ $ap->id }})" wire:confirm="App-Passwort „{{ $ap->label }}“ widerrufen?">
                                Widerrufen
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- 2. Temp Aliases --}}
    @if ($activeTool === 'temp_aliases')
        <div class="space-y-4">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;align-items:end;">
                <div>
                    <label class="block text-xs font-medium mb-1">Präfix (leer = zufällig)</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="tempLocalPart" placeholder="shop-2026" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Weiterleiten an</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="tempDestination">
                            <option value="">— Ziel-Postfach wählen —</option>
                            @foreach ($mailboxes as $mb)
                                <option value="{{ $mb }}">{{ $mb }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Gültigkeit</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="tempTtl">
                            <option value="1h">1 Stunde</option>
                            <option value="24h">24 Stunden</option>
                            <option value="7d">7 Tage</option>
                            <option value="30d">30 Tage</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Notiz (optional)</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="tempNote" placeholder="z. B. Newsletter" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <x-filament::button size="sm" color="primary" icon="heroicon-m-plus" wire:click="createTempAlias">
                        Temp-Alias anlegen
                    </x-filament::button>
                </div>
            </div>

            @if ($tempAliases->isNotEmpty())
                <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
                    @foreach ($tempAliases as $ta)
                        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                            <div>
                                <span class="font-mono font-semibold text-gray-900 dark:text-white">{{ $ta->alias_email }}</span>
                                <span class="text-gray-500 mx-1">→</span>
                                <span class="font-mono text-gray-600 dark:text-gray-300">{{ $ta->destination_email }}</span>
                                <x-filament::badge size="sm" color="warning" class="ml-2">Läuft ab: {{ $ta->expires_at }}</x-filament::badge>
                                @if ($ta->note)
                                    <span class="text-gray-400 ml-2">{{ $ta->note }}</span>
                                @endif
                            </div>
                            <x-filament::button size="xs" color="danger" outlined wire:click="deleteTempAlias({{ $ta->id }})" wire:confirm="Temp-Alias {{ $ta->alias_email }} löschen?">
                                Entfernen
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- 3. Rspamd Spam Quarantine --}}
    @if ($activeTool === 'quarantine')
        <div class="space-y-3">
            @if ($quarantine->isEmpty())
                <div class="py-6 text-center text-xs text-gray-500">
                    Aktuell befinden sich keine zurückgehaltenen Nachrichten in der Spam-Quarantäne für <strong>&#64;{{ $record->domain }}</strong>.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                                <th class="pb-2 font-medium">Zeit</th>
                                <th class="pb-2 font-medium">Absender</th>
                                <th class="pb-2 font-medium">Empfänger</th>
                                <th class="pb-2 font-medium">Betreff</th>
                                <th class="pb-2 font-medium">Score</th>
                                <th class="pb-2 font-medium text-right">Aktionen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($quarantine as $q)
                                <tr>
                                    <td class="py-2 font-mono text-gray-500 whitespace-nowrap">{{ $q->received_at }}</td>
                                    <td class="py-2 font-mono">{{ $q->sender }}</td>
                                    <td class="py-2 font-mono">{{ $q->recipient }}</td>
                                    <td class="py-2 text-gray-700 dark:text-gray-300">{{ $q->subject ?: '(kein Betreff)' }}</td>
                                    <td class="py-2"><x-filament::badge size="sm" color="warning">{{ $q->score }}</x-filament::badge></td>
                                    <td class="py-2 text-right whitespace-nowrap">
                                        <x-filament::button size="xs" color="success" outlined wire:click="quarantineAction({{ $q->id }}, 'release')">
                                            Freigeben (Ham)
                                        </x-filament::button>
                                        <x-filament::button size="xs" color="danger" outlined wire:click="quarantineAction({{ $q->id }}, 'delete')" class="ml-1">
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
    @endif

    {{-- 4. IMAP Sync --}}
    @if ($activeTool === 'imap_sync')
        <div class="space-y-4">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                <span class="text-xs text-gray-500">Migriere oder synchronisiere externe Postfächer (z. B. Strato, IONOS, Alt-Server) direkt in ein RivoCP-Postfach.</span>
                <x-filament::badge size="sm" :color="$imapsyncInstalled ? 'success' : 'warning'">
                    {{ $imapsyncInstalled ? 'imapsync bereit' : 'imapsync wird bei Bedarf automatisch installiert' }}
                </x-filament::badge>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end;">
                <div>
                    <label class="block text-xs font-medium mb-1">Ziel-Postfach (RivoCP)</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="syncTargetEmail">
                            <option value="">— Postfach wählen —</option>
                            @foreach ($mailboxes as $mb)
                                <option value="{{ $mb }}">{{ $mb }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Quell-IMAP-Server</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="syncSourceHost" placeholder="imap.alter-hoster.de" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Port &amp; Verschlüsselung</label>
                    <div style="display:grid;grid-template-columns:80px 1fr;gap:6px;">
                        <x-filament::input.wrapper>
                            <x-filament::input type="number" wire:model="syncSourcePort" />
                        </x-filament::input.wrapper>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model="syncSourceSsl">
                                <option value="ssl">SSL/TLS</option>
                                <option value="tls">STARTTLS</option>
                                <option value="none">Keine</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Quell-Benutzername</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="syncSourceUser" placeholder="info@domain.de" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Quell-Passwort</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="password" wire:model="syncSourcePass" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Intervall</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="syncInterval">
                            <option value="once">Einmalig (Migration)</option>
                            <option value="hourly">Stündlich</option>
                            <option value="daily">Täglich</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <x-filament::button size="sm" color="primary" icon="heroicon-m-arrow-path" wire:click="createSyncJob">
                        Sync starten
                    </x-filament::button>
                </div>
            </div>

            @if ($syncJobs->isNotEmpty())
                <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
                    @foreach ($syncJobs as $sj)
                        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                            <div>
                                <span class="font-mono font-semibold">{{ $sj->source_user }}@{{ $sj->source_host }}</span>
                                <span class="text-gray-500 mx-1">→</span>
                                <span class="font-mono">{{ $sj->target_email }}</span>
                                <x-filament::badge size="sm" :color="$sj->status === 'completed' ? 'success' : ($sj->status === 'failed' ? 'danger' : 'warning')" class="ml-2">{{ $sj->status }}</x-filament::badge>
                            </div>
                            <x-filament::button size="xs" color="danger" outlined wire:click="deleteSyncJob({{ $sj->id }})" wire:confirm="Sync-Job entfernen?">
                                Entfernen
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
