<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Clean 3-Tab App Store Switcher --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 dark:border-white/10 pb-3">
            @foreach([
                'software' => app()->getLocale() === 'de' ? 'Datenbank-Engines' : 'Database Engines',
                'apps' => app()->getLocale() === 'de' ? 'DB-Verwaltungs-Apps' : 'DB Management Apps',
                'modules' => app()->getLocale() === 'de' ? 'Module & Erweiterungen' : 'Modules & Extensions',
            ] as $tabKey => $tabLabel)
                <button
                    type="button"
                    wire:click="setTab('{{ $tabKey }}')"
                    class="rounded-lg px-4 py-2 text-xs font-semibold transition cursor-pointer {{ $activeTab === $tabKey ? 'bg-primary-600 text-white shadow-sm' : 'border border-gray-300 dark:border-white/15 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5' }}"
                >
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>

        {{-- TAB 1: Server Software (Database Engines & MariaDB Version Switcher) --}}
        @if($activeTab === 'software')
        <x-filament::section>
            <x-slot name="heading">
                {{ app()->getLocale() === 'de' ? 'Server-Software: Datenbank-Engines & Versionen' : 'Server Software: Database Engines & Versions' }}
            </x-slot>
            <x-slot name="description">
                {{ app()->getLocale() === 'de'
                    ? 'Installiere Datenbank-Engines in deiner gewünschten Version per 1-Klick automatisch über APT oder wechsle bestehende Versionen. Nur installierte Engines erscheinen später unter Datenbanken.'
                    : 'Install database engines in your preferred version automatically via APT or switch existing versions. Only installed engines appear under Databases.' }}
            </x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach($dbEngines as $eng)
                    <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $eng['label'] }}</h4>
                                    @if(! empty($eng['version']))
                                        <span class="rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[11px] font-medium text-gray-700 dark:text-gray-200">
                                            v{{ $eng['version'] }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $eng['subtitle'] }}
                                </p>
                            </div>
                            <span @class([
                                'shrink-0 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' => $eng['installed'],
                                'bg-gray-500/10 text-gray-500 dark:text-gray-400' => ! $eng['installed'],
                            ])>
                                {{ $eng['installed']
                                    ? (app()->getLocale() === 'de' ? 'Installiert' : 'Installed')
                                    : (app()->getLocale() === 'de' ? 'Verfügbar' : 'Available') }}
                            </span>
                        </div>

                        @php($hasMultiVersions = count($eng['versions'] ?? []) > 1)
                        <div class="flex items-center gap-2 pt-1">
                            @if($hasMultiVersions)
                                <select
                                    wire:model="targetEngineVersions.{{ $eng['key'] }}"
                                    class="min-w-0 flex-1 rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-2.5 py-1.5 text-xs text-gray-800 dark:text-gray-200 shadow-xs focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none"
                                >
                                    @if($eng['key'] === 'mariadb')
                                        <optgroup label="LTS (Empfohlen)">
                                            @foreach($mariaDbVersions['lts'] as $ver => $verLabel)
                                                <option value="{{ $ver }}">{{ $verLabel }}</option>
                                            @endforeach
                                        </optgroup>
                                        <optgroup label="Standard / Rolling">
                                            @foreach($mariaDbVersions['rolling'] as $ver => $verLabel)
                                                <option value="{{ $ver }}">{{ $verLabel }}</option>
                                            @endforeach
                                        </optgroup>
                                    @else
                                        @foreach($eng['versions'] as $ver => $verLabel)
                                            <option value="{{ $ver }}">{{ $verLabel }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            @endif

                            @if($eng['installed'])
                                @if($hasMultiVersions)
                                    <button
                                        type="button"
                                        wire:click="switchEngineVersion('{{ $eng['key'] }}')"
                                        wire:confirm="{{ app()->getLocale() === 'de' ? $eng['label'] . '-Version jetzt automatisch über APT wechseln?' : 'Switch ' . $eng['label'] . ' version automatically via APT now?' }}"
                                        class="shrink-0 rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500 cursor-pointer"
                                    >
                                        {{ app()->getLocale() === 'de' ? 'Wechseln' : 'Switch' }}
                                    </button>
                                @endif
                            @else
                                <button
                                    type="button"
                                    wire:click="installDatabaseEngine('{{ $eng['key'] }}')"
                                    wire:confirm="{{ app()->getLocale() === 'de' ? $eng['label'] . ' jetzt automatisch per APT installieren?' : 'Install ' . $eng['label'] . ' automatically via APT now?' }}"
                                    class="shrink-0 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 cursor-pointer"
                                >
                                    {{ app()->getLocale() === 'de' ? 'Installieren' : 'Install' }}
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
        @endif

        {{-- TAB 2: Open-Source Database Management Web UIs --}}
        @if($activeTab === 'apps')
        <x-filament::section>
            <x-slot name="heading">
                {{ app()->getLocale() === 'de' ? 'Datenbank-Verwaltungs-Apps (Open Source)' : 'Database Management Web UIs (Open Source)' }}
            </x-slot>
            <x-slot name="description">
                {{ app()->getLocale() === 'de'
                    ? 'Installiere schlanke Open-Source-Web-Oberflächen für deine Datenbank-Engines. Installierte Apps werden automatisch als Schnellzugriff in der Datenbanken-Leiste eingebunden.'
                    : 'Install lightweight open-source web UIs for your database engines. Installed apps automatically appear as toolbar shortcuts under Databases.' }}
            </x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($dbAdminApps as $app)
                    <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $app['name'] }}</h4>
                                    <span class="rounded border border-gray-200 dark:border-white/10 px-1.5 py-0.5 text-[10px] font-medium text-gray-500 dark:text-gray-400">
                                        {{ $app['license'] }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                                    {{ app()->getLocale() === 'de' ? $app['summary_de'] : $app['summary_en'] }}
                                </p>
                                <p class="mt-1 text-[11px] text-gray-400">
                                    Engines: <code>{{ implode(', ', $app['engines']) }}</code>
                                </p>
                            </div>
                            <span @class([
                                'shrink-0 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' => $app['installed'],
                                'bg-gray-500/10 text-gray-500 dark:text-gray-400' => ! $app['installed'],
                            ])>
                                {{ $app['installed']
                                    ? (app()->getLocale() === 'de' ? 'Installiert' : 'Installed')
                                    : (app()->getLocale() === 'de' ? 'Verfügbar' : 'Available') }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            @if($app['installed'])
                                <a href="{{ $app['url'] }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-500">
                                    {{ app()->getLocale() === 'de' ? 'Öffnen ↗' : 'Open ↗' }}
                                </a>
                            @else
                                <button
                                    type="button"
                                    wire:click="installDatabaseAdminApp('{{ $app['id'] }}')"
                                    wire:confirm="{{ app()->getLocale() === 'de' ? $app['name'] . ' jetzt automatisch installieren?' : 'Install ' . $app['name'] . ' automatically now?' }}"
                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 cursor-pointer"
                                >
                                    {{ app()->getLocale() === 'de' ? 'Installieren' : 'Install' }}
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
        @endif

        {{-- TAB 3: RivoCP Modules & Extension Registry --}}
        @if($activeTab === 'modules')
        <x-filament::section>
            <x-slot name="heading">
                {{ app()->getLocale() === 'de' ? 'Module & Erweiterungen' : 'Modules & Extensions' }}
            </x-slot>
            <x-slot name="description">
                {{ app()->getLocale() === 'de'
                    ? 'Aktiviere, deaktiviere oder installiere modulare RivoCP-Funktionen, Server-Add-ons und Themes.'
                    : 'Enable, disable, or install modular RivoCP features, server add-ons, and themes.' }}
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

                    <select
                        wire:model.live="selectedCategory"
                        class="rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-2.5 py-1.5 text-xs text-gray-800 dark:text-gray-200 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none"
                    >
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">
                                {{ $cat === 'All' ? (app()->getLocale() === 'de' ? 'Alle Kategorien' : 'All Categories') : $cat }}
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
                                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $ext['name'] }}</h4>
                                            <span class="rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[10px] text-gray-600 dark:text-gray-300">
                                                v{{ $ext['version'] }}
                                            </span>
                                        </div>
                                        <span class="text-[11px] font-medium text-primary-600 dark:text-primary-400">
                                            {{ $ext['category'] }}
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
                                    {{ $ext['summary'] }}
                                </p>

                                @if(!empty($ext['theme_colors']))
                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                        @foreach($ext['theme_colors'] as $label => $hex)
                                            <span class="inline-flex items-center gap-1 rounded border border-gray-200 dark:border-white/10 px-1.5 py-0.5 text-[10px] text-gray-500 dark:text-gray-400">
                                                <span class="inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $hex }}"></span>
                                                {{ $label }}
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
        @endif
    </div>
</x-filament-panels::page>
