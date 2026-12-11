<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                {{ app()->getLocale() === 'de' ? 'Datenbank-Engines & Versionen' : 'Database Engines & Versions' }}
            </x-slot>
            <x-slot name="description">
                {{ app()->getLocale() === 'de'
                    ? 'Installiere Datenbank-Engines in deiner gewünschten Version per 1-Klick automatisch über APT oder wechsle bestehende Versionen. Nur installierte Engines stehen unter Datenbanken zur Auswahl.'
                    : 'Install database engines in your preferred version automatically via APT or switch existing versions. Only installed engines appear under Databases.' }}
            </x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach($dbEngines as $eng)
                    <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 p-4 space-y-3 bg-white dark:bg-gray-900/40">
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

        <x-filament::section>
            <x-slot name="heading">
                {{ app()->getLocale() === 'de' ? 'Datenbank-Verwaltungs-Apps (Open Source)' : 'Database Management Web UIs (Open Source)' }}
            </x-slot>
            <x-slot name="description">
                {{ app()->getLocale() === 'de'
                    ? 'Installiere schlanke Open-Source-Web-Oberflächen für deine Datenbank-Engines. Installierte Apps stehen allen berechtigten Nutzern direkt als Schnellzugriff unter Datenbanken zur Verfügung.'
                    : 'Install lightweight open-source web UIs for your database engines. Installed apps automatically appear as toolbar shortcuts for all authorized users under Databases.' }}
            </x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach($dbAdminApps as $app)
                    <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 p-4 space-y-3 bg-white dark:bg-gray-900/40">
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
    </div>
</x-filament-panels::page>
