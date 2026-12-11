<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Clean 3-Tab App Store Switcher --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 dark:border-white/10 pb-3">
            @foreach([
                'software' => app()->getLocale() === 'de' ? 'Server-Software (DB-Engines & MariaDB)' : 'Server Software (DB Engines & MariaDB)',
                'apps' => app()->getLocale() === 'de' ? 'Verwaltungs-Apps (Open Source)' : 'Management Web UIs (Open Source)',
                'modules' => app()->getLocale() === 'de' ? 'RivoCP Module & Registry' : 'RivoCP Modules & Registry',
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
                RivoCP Extension Store & OpenAPI 3.1 Control Plane
            </x-slot>
            <x-slot name="description">
                Install, enable, disable, or uninstall modular RivoCP services and server add-ons per cluster node. Every module exposes standardized REST endpoints under <code>/api/v1/&lt;module&gt;</code>.
            </x-slot>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    @foreach($categories as $cat)
                        <button
                            type="button"
                            wire:click="setCategory('{{ $cat }}')"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $selectedCategory === $cat ? 'bg-sky-600 text-white shadow-sm' : 'border border-gray-300 dark:border-white/15 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5' }}"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        wire:click="syncRegistry"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-500"
                    >
                        Sync Registry
                    </button>
                    <a href="/docs/api" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-sky-500">
                        OpenAPI Docs (/docs/api)
                    </a>
                    <a href="/docs/api.json" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 dark:border-white/15 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5">
                        OpenAPI 3.1 JSON
                    </a>
                </div>
            </div>
        </x-filament::section>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach($extensions as $ext)
                <x-filament::section>
                    <x-slot name="heading">
                        {{ $ext['name'] }}
                        <span class="text-xs font-normal text-gray-400">v{{ $ext['version'] }}</span>
                    </x-slot>
                    <x-slot name="headerEnd">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex items-center rounded-full bg-sky-500/10 px-2 py-0.5 text-xs font-medium text-sky-600 dark:text-sky-400">
                                {{ $ext['category'] }}
                            </span>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $ext['enabled'] ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-gray-500/10 text-gray-500' }}">
                                {{ ucfirst($ext['status']) }}
                            </span>
                        </div>
                    </x-slot>

                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">{{ $ext['summary'] }}</p>

                    @if(!empty($ext['theme_colors']))
                        <div class="mb-3 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <strong>Palette:</strong>
                            @foreach($ext['theme_colors'] as $label => $hex)
                                <span class="inline-flex items-center gap-1 rounded border border-gray-300/40 px-1.5 py-0.5">
                                    <span class="inline-block h-3 w-3 rounded-full" style="background-color: {{ $hex }}"></span>
                                    {{ $label }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <div class="space-y-1.5 text-xs text-gray-500 dark:text-gray-400 mb-4">
                        <div><strong>Server Roles:</strong> <code>{{ implode(', ', $ext['capabilities']) }}</code></div>
                        @if($ext['api_base'])
                            <div><strong>OpenAPI Base:</strong> <code>{{ $ext['api_base'] }}</code></div>
                        @endif
                        <div>
                            <strong>Cluster Nodes:</strong>
                            @if(count($ext['nodes']) > 0)
                                {{ implode(', ', $ext['nodes']) }}
                            @else
                                <span class="text-amber-600 dark:text-amber-400">No active node with this role</span>
                            @endif
                        </div>
                        <details class="pt-1">
                            <summary class="cursor-pointer font-medium text-sky-600 dark:text-sky-400">Server Install Command</summary>
                            <pre class="mt-1 overflow-x-auto rounded bg-gray-900 p-2 text-[11px] text-emerald-300">{{ $ext['install_command'] }}</pre>
                        </details>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if(!$ext['enabled'])
                            <button
                                type="button"
                                wire:click="installExtension('{{ $ext['id'] }}')"
                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                            >
                                {{ $ext['status'] === 'disabled' ? 'Enable' : 'Install & Enable' }}
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="disableExtension('{{ $ext['id'] }}')"
                                class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500"
                            >
                                Disable
                            </button>
                            <button
                                type="button"
                                wire:click="uninstallExtension('{{ $ext['id'] }}')"
                                class="rounded-lg border border-red-400/40 px-3 py-1.5 text-xs font-semibold text-red-600 dark:text-red-400 hover:bg-red-500/10"
                            >
                                Uninstall
                            </button>
                        @endif
                    </div>
                </x-filament::section>
            @endforeach
        </div>
        @endif
    </div>
</x-filament-panels::page>
