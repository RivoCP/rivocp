<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                {{ app()->getLocale() === 'de' ? 'Module, Erweiterungen & Themes' : 'Modules, Extensions & Themes' }}
            </x-slot>
            <x-slot name="description">
                {{ app()->getLocale() === 'de'
                    ? 'Aktiviere, deaktiviere oder installiere modulare RivoCP-Module, Server-Add-ons und Themes. Modul-spezifische Dienste (wie Datenbank-Engines & Verwaltungs-Apps) werden direkt im jeweiligen Modul verwaltet.'
                    : 'Enable, disable, or install modular RivoCP modules, server add-ons, and themes. Module-specific services (such as database engines & management apps) are managed directly inside their respective module.' }}
            </x-slot>

            {{-- Compact Filter & Search Toolbar --}}
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[240px]">
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="moduleSearch"
                        placeholder="{{ app()->getLocale() === 'de' ? 'Module durchsuchen...' : 'Search modules...' }}"
                        class="w-full sm:w-64 rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 py-1.5 text-xs text-gray-800 dark:text-gray-200 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none"
                    />

                    @php
                        $isDe = app()->getLocale() === 'de';
                        $catMap = [
                            'Files & Storage' => 'Dateien & Speicher',
                            'Security' => 'Sicherheit',
                            'Web' => 'Web',
                            'Database' => 'Datenbank',
                            'Mail' => 'E-Mail',
                            'DNS' => 'DNS',
                            'Backup & Ops' => 'Backup & Betrieb',
                            'Containers' => 'Container',
                            'Themes' => 'Designs',
                        ];
                        $swatchMap = [
                            'primary' => 'Primär',
                            'accent' => 'Akzent',
                            'surface' => 'Oberfläche',
                        ];
                        $nameMap = [
                            'File Manager (FileGator v8)' => 'Dateimanager (FileGator v8)',
                            'CrowdSec Security' => 'CrowdSec-Sicherheit',
                            'Web Hosting' => 'Webhosting',
                            'Databases' => 'Datenbanken',
                            'Mail Server' => 'E-Mail-Server',
                            'DNS Server' => 'DNS-Server',
                            'TLS Certificates (ACME)' => 'TLS-Zertifikate (ACME)',
                            'FTP / File Transfer' => 'FTP / Dateiübertragung',
                            'BorgBackup Offsite Engine' => 'BorgBackup Offsite-Engine',
                            'Docker Engine & Compose V2' => 'Docker Engine & Compose V2',
                            'CrowdSec Web UI' => 'CrowdSec Web-Oberfläche',
                            'RivoCP Midnight Cyan Theme' => 'RivoCP Midnight Cyan Design',
                            'RivoCP Emerald Ops Theme' => 'RivoCP Emerald Ops Design',
                            'RivoCP Clean Slate Theme' => 'RivoCP Clean Slate Design',
                        ];
                        $summaryMap = [
                            'File Manager (FileGator v8)' => 'Integrierter WebFTP-Dateimanager mit chroot-Isolation und 1-Klick-HMAC-SSO.',
                            'CrowdSec Security' => 'All-in-One CrowdSec-IPS: Live-Alarme, aktive Sperren, IP-Inspektor, Hub-Marktplatz, Allowlists & Multi-Server-Flotte.',
                            'Web Hosting' => 'NGINX-, Apache2- & Caddy-VHosts, PHP-FPM, HTTP/3, Reverse-Proxy, 1-Klick-Apps & Staging.',
                            'Databases' => 'MariaDB-, PostgreSQL-, Valkey/Redis- & MongoDB-Instanzen inkl. phpMyAdmin/Adminer-SSO.',
                            'Mail Server' => 'Postfix, Dovecot, Rspamd, DKIM/DMARC/ARC/DANE/MTA-STS, SnappyMail & Quarantäne.',
                            'DNS Server' => 'Lokales BIND9/PowerDNS sowie bidirektionale Cloudflare-Zonensynchronisation & DNSSEC.',
                            'TLS Certificates (ACME)' => 'Automatische EC-384 Let’s Encrypt / ACME-Zertifikate mit Multi-Service-Bindung.',
                            'FTP / File Transfer' => 'Sichere FTPS- & SFTP-Zugänge mit Chroot-Isolation pro Website.',
                            'BorgBackup Offsite Engine' => 'Verschlüsselte, deduplizierte Offsite-Backups via BorgBackup, Restic, Rclone & S3.',
                            'Docker Engine & Compose V2' => 'Container-Stacks, Docker Compose v2, Reverse-Proxy-Routing, Backups & Git Auto-Deploy.',
                            'CrowdSec Web UI' => 'Erweiterte CrowdSec-Oberfläche für LAPI-Flottenverwaltung & Hub-Audit.',
                            'RivoCP Midnight Cyan Theme' => 'Dunkles High-Contrast-Design mit Cyan-Akzenten für den Nachtbetrieb.',
                            'RivoCP Emerald Ops Theme' => 'Modernes Operations-Design mit Smaragdgrün-Akzenten.',
                            'RivoCP Clean Slate Theme' => 'Klares, reduziertes Schiefergrau-Design für maximale Übersicht.',
                        ];
                    @endphp
                    <select
                        wire:model.live="selectedCategory"
                        class="rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-2.5 py-1.5 text-xs text-gray-800 dark:text-gray-200 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none"
                    >
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">
                                {{ $cat === 'All' ? ($isDe ? 'Alle Kategorien' : 'All Categories') : ($isDe ? ($catMap[$cat] ?? $cat) : $cat) }}
                            </option>
                        @endforeach
                    </select>

                    <div class="inline-flex rounded-lg border border-gray-200 dark:border-white/10 p-0.5 bg-gray-50 dark:bg-white/5">
                        @foreach([
                            'all' => app()->getLocale() === 'de' ? 'Alle' : 'All',
                            'active' => app()->getLocale() === 'de' ? 'Aktiv' : 'Active',
                            'available' => app()->getLocale() === 'de' ? 'Verfügbar' : 'Available',
                        ] as $stKey => $stLabel)
                            <button
                                type="button"
                                wire:click="$set('moduleStatusFilter', '{{ $stKey }}')"
                                class="rounded-md px-2.5 py-1 text-xs font-medium transition cursor-pointer {{ $moduleStatusFilter === $stKey ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-xs' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200' }}"
                            >
                                {{ $stLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        wire:click="syncRegistry"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 cursor-pointer"
                    >
                        {{ app()->getLocale() === 'de' ? 'Registry aktualisieren' : 'Sync Registry' }}
                    </button>
                    <a
                        href="/docs/api"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="rounded-lg border border-gray-300 dark:border-white/15 px-2.5 py-1.5 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5"
                    >
                        API-Docs ↗
                    </a>
                </div>
            </div>

            {{-- Clean 3-Column Module Cards --}}
            @if(count($extensions) === 0)
                <div class="rounded-xl border border-dashed border-gray-300 dark:border-white/15 p-8 text-center text-xs text-gray-500 dark:text-gray-400">
                    {{ app()->getLocale() === 'de' ? 'Keine Module für die aktuelle Filterauswahl gefunden.' : 'No modules match the current filter.' }}
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($extensions as $ext)
                        <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 p-4 space-y-3 bg-white dark:bg-gray-900/40">
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $isDe ? ($nameMap[$ext['name']] ?? $ext['name']) : $ext['name'] }}</h4>
                                            <span class="rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[10px] text-gray-600 dark:text-gray-300">
                                                v{{ $ext['version'] }}
                                            </span>
                                        </div>
                                        <span class="text-[11px] font-medium text-primary-600 dark:text-primary-400">
                                            {{ $isDe ? ($catMap[$ext['category']] ?? $ext['category']) : $ext['category'] }}
                                        </span>
                                    </div>

                                    <span @class([
                                        'shrink-0 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                                        'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' => $ext['enabled'],
                                        'bg-gray-500/10 text-gray-500 dark:text-gray-400' => ! $ext['enabled'],
                                    ])>
                                        {{ $ext['enabled']
                                            ? (app()->getLocale() === 'de' ? 'Aktiv' : 'Active')
                                            : ($ext['status'] === 'disabled'
                                                ? (app()->getLocale() === 'de' ? 'Deaktiviert' : 'Disabled')
                                                : (app()->getLocale() === 'de' ? 'Verfügbar' : 'Available')) }}
                                    </span>
                                </div>

                                <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300 line-clamp-2">
                                    {{ $isDe ? ($summaryMap[$ext['name']] ?? $ext['summary']) : $ext['summary'] }}
                                </p>

                                @if(!empty($ext['theme_colors']))
                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                        @foreach($ext['theme_colors'] as $label => $hex)
                                            <span class="inline-flex items-center gap-1 rounded border border-gray-200 dark:border-white/10 px-1.5 py-0.5 text-[10px] text-gray-500 dark:text-gray-400">
                                                <span class="inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $hex }}"></span>
                                                {{ $isDe ? ($swatchMap[strtolower((string) $label)] ?? $label) : $label }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <details class="pt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                    <summary class="cursor-pointer select-none font-medium text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">
                                        {{ app()->getLocale() === 'de' ? 'Technische Details' : 'Technical Details' }}
                                    </summary>
                                    <div class="mt-2 space-y-1 rounded-lg bg-gray-50 dark:bg-white/5 p-2.5">
                                        <div><strong>Rollen:</strong> <code>{{ implode(', ', $ext['capabilities']) }}</code></div>
                                        @if($ext['api_base'])
                                            <div><strong>API:</strong> <code>{{ $ext['api_base'] }}</code></div>
                                        @endif
                                        <div>
                                            <strong>Nodes:</strong>
                                            {{ count($ext['nodes']) > 0 ? implode(', ', $ext['nodes']) : '—' }}
                                        </div>
                                        @if(!empty($ext['install_command']))
                                            <pre class="mt-1.5 overflow-x-auto rounded bg-gray-900 p-2 text-[10px] text-emerald-300">{{ $ext['install_command'] }}</pre>
                                        @endif
                                    </div>
                                </details>
                            </div>

                            <div class="flex items-center gap-2 pt-2 border-t border-gray-100 dark:border-white/5">
                                @if(!$ext['enabled'])
                                    <button
                                        type="button"
                                        wire:click="installExtension('{{ $ext['id'] }}')"
                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 cursor-pointer"
                                    >
                                        {{ $ext['status'] === 'disabled'
                                            ? (app()->getLocale() === 'de' ? 'Aktivieren' : 'Enable')
                                            : (app()->getLocale() === 'de' ? 'Installieren' : 'Install') }}
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="disableExtension('{{ $ext['id'] }}')"
                                        class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500 cursor-pointer"
                                    >
                                        {{ app()->getLocale() === 'de' ? 'Deaktivieren' : 'Disable' }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="uninstallExtension('{{ $ext['id'] }}')"
                                        wire:confirm="{{ app()->getLocale() === 'de' ? $ext['name'] . ' wirklich deinstallieren?' : 'Uninstall ' . $ext['name'] . '?' }}"
                                        class="rounded-lg border border-red-400/40 px-3 py-1.5 text-xs font-semibold text-red-600 dark:text-red-400 hover:bg-red-500/10 cursor-pointer"
                                    >
                                        {{ app()->getLocale() === 'de' ? 'Entfernen' : 'Remove' }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
