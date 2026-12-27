@php
    $isDe = app()->getLocale() === 'de';
    $summary = $this->summary;
    $permissionOptions = \RivoCP\Dns\Support\CloudflareTokenLinkGenerator::optionsForLocale();
    $deepLink = $this->cloudflareDeepLink;
    $savedCf = $this->savedCloudflareProvider;
@endphp

<x-filament-panels::page>
    <div class="mx-auto w-full max-w-5xl space-y-6">
        {{-- Readiness Progress Header --}}
        <x-filament::section>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base font-semibold tracking-tight text-gray-950 dark:text-white">
                            {{ $isDe ? 'Server-Bereitschaft' : 'Server Readiness' }}
                        </h2>
                        <x-filament::badge :color="$summary['percent'] >= 100 ? 'success' : 'primary'">
                            {{ $summary['done_count'] }} / {{ $summary['total_count'] }} ({{ $summary['percent'] }}%)
                        </x-filament::badge>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $isDe
                            ? 'Richte die wichtigsten Grundlagen für deinen RivoCP-Server Schritt für Schritt ein.'
                            : 'Configure the essential foundations for your RivoCP server step by step.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($summary['completed'])
                        <x-filament::button color="gray" size="sm" wire:click="resetOnboarding">
                            {{ $isDe ? 'Banner wieder anzeigen' : 'Show Dashboard Banner' }}
                        </x-filament::button>
                    @endif
                    <x-filament::button color="success" icon="heroicon-o-check-circle" wire:click="completeOnboarding">
                        {{ $isDe ? 'Ersteinrichtung abschließen' : 'Complete Onboarding' }}
                    </x-filament::button>
                </div>
            </div>

            <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-zinc-800">
                <div
                    class="h-full rounded-full bg-gray-900 transition-all duration-300 dark:bg-white"
                    style="width: {{ max(4, (int) $summary['percent']) }}%"
                ></div>
            </div>

            <div class="mt-5" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                <x-filament::button
                    size="sm"
                    :color="$step === 1 ? 'primary' : 'gray'"
                    :outlined="$step !== 1"
                    icon="heroicon-o-cloud"
                    wire:click="setStep(1)"
                >
                    {{ $isDe ? '1. Cloudflare DNS' : '1. Cloudflare DNS' }}
                </x-filament::button>

                <x-filament::button
                    size="sm"
                    :color="$step === 2 ? 'primary' : 'gray'"
                    :outlined="$step !== 2"
                    icon="heroicon-o-code-bracket"
                    wire:click="setStep(2)"
                >
                    {{ $isDe ? '2. PHP-FPM & Web' : '2. PHP-FPM & Web' }}
                </x-filament::button>

                <x-filament::button
                    size="sm"
                    :color="$step === 3 ? 'primary' : 'gray'"
                    :outlined="$step !== 3"
                    icon="heroicon-o-shield-check"
                    wire:click="setStep(3)"
                >
                    {{ $isDe ? '3. Sicherheit & Tools' : '3. Security & Tools' }}
                </x-filament::button>

                <x-filament::button
                    size="sm"
                    :color="$step === 4 ? 'primary' : 'gray'"
                    :outlined="$step !== 4"
                    icon="heroicon-o-clipboard-document-check"
                    wire:click="setStep(4)"
                >
                    {{ $isDe ? '4. Übersicht' : '4. Summary' }}
                </x-filament::button>
            </div>
        </x-filament::section>

        {{-- STEP 1: Cloudflare DNS & API Token Permission Generator --}}
        @if($step === 1)
            <x-filament::section>
                <x-slot name="heading">
                    {{ $isDe ? 'Schritt 1: Cloudflare DNS & API-Token Rechte-Generator' : 'Step 1: Cloudflare DNS & API Token Permission Generator' }}
                </x-slot>
                <x-slot name="description">
                    {{ $isDe
                        ? 'Wähle die benötigten Rechte aus, erstelle den Token mit 1 Klick direkt bei Cloudflare und füge ihn unten ein.'
                        : 'Choose the required permissions, create the token in 1 click directly at Cloudflare, and paste it below.' }}
                </x-slot>

                <div class="space-y-6">
                    {{-- Saved Cloudflare Token Confirmation & Capabilities Overview --}}
                    @if($savedCf)
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-500/30 dark:bg-emerald-950/30">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-filament::badge color="success" icon="heroicon-o-check-circle">
                                            {{ $isDe ? 'Cloudflare-Token gespeichert' : 'Cloudflare Token Saved' }}
                                        </x-filament::badge>
                                        <span class="text-sm font-semibold text-gray-900 dark:text-white">
                                            {{ $savedCf->name }}
                                        </span>
                                        <span class="font-mono text-xs text-gray-500 dark:text-gray-400">
                                            ••••••••••••
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-600 dark:text-gray-300">
                                        {{ $isDe
                                            ? 'Verschlüsselt gespeichert. Standard-Proxy: ' . (strtolower((string) $savedCf->default_proxied) === 'y' ? 'Aktiv' : 'DNS-Only') . ($savedCf->account_id ? ' · Account ID: ' . $savedCf->account_id : '')
                                            : 'Stored encrypted at rest. Default proxy: ' . (strtolower((string) $savedCf->default_proxied) === 'y' ? 'Proxied' : 'DNS-Only') . ($savedCf->account_id ? ' · Account ID: ' . $savedCf->account_id : '') }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-filament::button
                                        size="sm"
                                        color="gray"
                                        icon="heroicon-o-shield-check"
                                        wire:click="inspectSavedCloudflareToken"
                                    >
                                        {{ $isDe ? 'Token & Zonen prüfen' : 'Inspect Token & Zones' }}
                                    </x-filament::button>
                                    <x-filament::button
                                        size="sm"
                                        color="gray"
                                        tag="a"
                                        href="/admin/dns-providers"
                                    >
                                        {{ $isDe ? 'DNS-Provider öffnen' : 'Open DNS Providers' }}
                                    </x-filament::button>
                                </div>
                            </div>

                            {{-- Capabilities & Accessible Zones --}}
                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-emerald-200/70 pt-3 dark:border-emerald-500/20">
                                <x-filament::badge color="success" size="sm">DNS Sync & Auto-Fix</x-filament::badge>
                                <x-filament::badge color="success" size="sm">ACME DNS-01 (dns_cf)</x-filament::badge>
                                <x-filament::badge color="info" size="sm">SPF / DKIM / DMARC Push</x-filament::badge>
                                @if(is_array($cfInspection))
                                    <x-filament::badge :color="$cfInspection['ok'] ? 'success' : 'danger'" size="sm">
                                        {{ $cfInspection['ok']
                                            ? ($isDe ? "Live geprüft ({$cfInspection['checked_at']}): {$cfInspection['zone_count']} Zone(n)" : "Verified ({$cfInspection['checked_at']}): {$cfInspection['zone_count']} zone(s)")
                                            : ($isDe ? 'Prüfung fehlgeschlagen' : 'Verification failed') }}
                                    </x-filament::badge>
                                @endif
                            </div>

                            @if(is_array($cfInspection) && ! empty($cfInspection['zones']))
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach($cfInspection['zones'] as $zone)
                                        <x-filament::badge :color="$zone['status'] === 'active' ? 'gray' : 'warning'" size="sm">
                                            {{ $zone['name'] }}
                                        </x-filament::badge>
                                    @endforeach
                                    @if(($cfInspection['zone_count'] ?? 0) > count($cfInspection['zones']))
                                        <x-filament::badge color="gray" size="sm">
                                            +{{ $cfInspection['zone_count'] - count($cfInspection['zones']) }}
                                        </x-filament::badge>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Token Builder Inputs --}}
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="cf-token-name" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $isDe ? 'Token-Name bei Cloudflare' : 'Cloudflare Token Name' }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    id="cf-token-name"
                                    type="text"
                                    wire:model.live.blur="cfTokenName"
                                />
                            </x-filament::input.wrapper>
                        </div>

                        <div class="space-y-1.5">
                            <label for="cf-zone-scope" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $isDe ? 'Zonen-Bereich' : 'Zone Scope' }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input.select id="cf-zone-scope" wire:model.live="cfZoneScope">
                                    <option value="all">{{ $isDe ? 'Alle Zonen (Empfohlen)' : 'All zones (Recommended)' }}</option>
                                    <option value="specific">{{ $isDe ? 'Einzelne Zonen (bei CF wählen)' : 'Specific zones (pick in CF)' }}</option>
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>
                    </div>

                    {{-- Permissions Checklist --}}
                    <div class="space-y-2.5">
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ $isDe ? 'Benötigte Cloudflare-Berechtigungen' : 'Required Cloudflare Permissions' }}
                        </p>
                        <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                            @foreach($permissionOptions as $permId => $permLabel)
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 bg-gray-50/60 p-3 text-sm transition hover:border-gray-300 dark:border-zinc-800 dark:bg-zinc-900/60 dark:hover:border-zinc-700">
                                    <x-filament::input.checkbox
                                        value="{{ $permId }}"
                                        wire:model.live="cfPermissions"
                                        class="mt-0.5 shrink-0"
                                    />
                                    <span class="leading-snug text-gray-800 dark:text-gray-200">{{ $permLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Deep-Link Actions --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <x-filament::button
                            tag="a"
                            href="{{ $deepLink }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="warning"
                            icon="heroicon-o-arrow-top-right-on-square"
                        >
                            {{ $isDe ? 'API-Token jetzt bei Cloudflare erstellen' : 'Create API Token at Cloudflare' }}
                        </x-filament::button>

                        <x-filament::button
                            tag="a"
                            href="{{ \RivoCP\Dns\Support\CloudflareTokenLinkGenerator::DASHBOARD_BASE_URL }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="gray"
                            icon="heroicon-o-key"
                        >
                            {{ $isDe ? 'Cloudflare Token-Übersicht' : 'Cloudflare Token Overview' }}
                        </x-filament::button>
                    </div>

                    <div class="border-t border-gray-200 pt-5 dark:border-zinc-800">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div class="space-y-1.5">
                                <label for="cf-provider-name" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ $isDe ? 'Provider-Name' : 'Provider Name' }}
                                </label>
                                <x-filament::input.wrapper>
                                    <x-filament::input
                                        id="cf-provider-name"
                                        type="text"
                                        wire:model="cfProviderName"
                                    />
                                </x-filament::input.wrapper>
                            </div>

                            <div class="space-y-1.5">
                                <label for="cf-api-token" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                                    Cloudflare API Token
                                </label>
                                <x-filament::input.wrapper>
                                    <x-filament::input
                                        id="cf-api-token"
                                        type="password"
                                        wire:model="cfApiToken"
                                        placeholder="{{ $savedCf ? ($isDe ? 'Leer lassen zum Behalten oder neues Token einfügen...' : 'Leave empty to keep saved token, or paste new one...') : 'cf_...' }}"
                                        autocomplete="new-password"
                                    />
                                </x-filament::input.wrapper>
                            </div>

                            <div class="space-y-1.5">
                                <label for="cf-account-id" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                                    Account ID ({{ $isDe ? 'optional' : 'optional' }})
                                </label>
                                <x-filament::input.wrapper>
                                    <x-filament::input
                                        id="cf-account-id"
                                        type="text"
                                        wire:model.live.blur="cfAccountId"
                                    />
                                </x-filament::input.wrapper>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4 border-t border-gray-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800">
                        <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-gray-800 dark:text-gray-200">
                            <x-filament::input.checkbox wire:model="cfDefaultProxied" />
                            <span>{{ $isDe ? 'A/AAAA/CNAME standardmäßig über Cloudflare proxyn' : 'Proxy A/AAAA/CNAME through Cloudflare by default' }}</span>
                        </label>

                        <div class="flex items-center gap-2">
                            <x-filament::button icon="heroicon-o-check" wire:click="saveCloudflareProvider">
                                {{ $isDe ? 'Cloudflare speichern & prüfen' : 'Save & Verify Cloudflare' }}
                            </x-filament::button>
                            <x-filament::button color="gray" wire:click="setStep(2)">
                                {{ $isDe ? 'Weiter →' : 'Next →' }}
                            </x-filament::button>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @endif

        {{-- STEP 2: PHP-FPM & Web-Stack --}}
        @if($step === 2)
            <x-filament::section>
                <x-slot name="heading">
                    {{ $isDe ? 'Schritt 2: PHP-FPM Versionen & Web-Stack' : 'Step 2: PHP-FPM Versions & Web Stack' }}
                </x-slot>
                <x-slot name="description">
                    {{ $isDe
                        ? 'Erkenne installierte PHP-FPM-Versionen (8.1 – 8.5) automatisch ohne manuelle Pfade.'
                        : 'Auto-discover installed PHP-FPM versions (8.1 – 8.5) with zero manual path configuration.' }}
                </x-slot>

                <div class="space-y-5">
                    <div class="flex flex-col gap-4 rounded-lg border border-gray-200 bg-gray-50/60 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-900/60">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                    {{ $summary['checks']['php_versions'][$isDe ? 'title_de' : 'title_en'] }}
                                </p>
                                <x-filament::badge :color="$summary['checks']['php_versions']['done'] ? 'success' : 'warning'">
                                    {{ $summary['checks']['php_versions']['done'] ? ($isDe ? 'Bereit' : 'Ready') : ($isDe ? 'Offen' : 'Pending') }}
                                </x-filament::badge>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $summary['checks']['php_versions'][$isDe ? 'detail_de' : 'detail_en'] }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-filament::button icon="heroicon-o-magnifying-glass" wire:click="detectPhpVersions">
                                {{ $isDe ? 'PHP-Versionen automatisch erkennen' : 'Auto-Detect PHP Versions' }}
                            </x-filament::button>
                            <x-filament::button color="gray" tag="a" href="/admin/server-phps">
                                {{ $isDe ? 'PHP-Versionen öffnen' : 'Open PHP Versions' }}
                            </x-filament::button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-gray-200 pt-4 dark:border-zinc-800">
                        <x-filament::button color="gray" wire:click="setStep(1)">
                            ← {{ $isDe ? 'Zurück' : 'Back' }}
                        </x-filament::button>
                        <x-filament::button wire:click="setStep(3)">
                            {{ $isDe ? 'Weiter →' : 'Next →' }}
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endif

        {{-- STEP 3: Security, 2FA, Monitoring & Backups --}}
        @if($step === 3)
            <x-filament::section>
                <x-slot name="heading">
                    {{ $isDe ? 'Schritt 3: Sicherheit, Monitoring & Backups' : 'Step 3: Security, Monitoring & Backups' }}
                </x-slot>

                <div class="space-y-3">
                    @foreach([
                        ['key' => 'admin_2fa', 'url' => \App\Filament\Pages\UserProfile::getUrl() . '#two-factor', 'btn_de' => '2FA & Profil öffnen', 'btn_en' => 'Open 2FA & Profile'],
                        ['key' => 'beszel_monitoring', 'url' => \App\Filament\Pages\IntegratedServicesPage::getUrl(), 'btn_de' => 'Beszel & SnappyMail SSO', 'btn_en' => 'Beszel & SnappyMail SSO'],
                        ['key' => 'turnstile', 'url' => \App\Filament\Pages\SystemConfig::getUrl(), 'btn_de' => 'Turnstile konfigurieren', 'btn_en' => 'Configure Turnstile'],
                        ['key' => 'backups', 'url' => \App\Filament\Resources\BackupTargets\BackupTargetResource::getUrl(), 'btn_de' => 'Backup-Ziele öffnen', 'btn_en' => 'Open Backup Targets'],
                    ] as $item)
                        @php $c = $summary['checks'][$item['key']]; @endphp
                        <div class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-gray-50/60 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-900/60">
                            <div class="flex items-start gap-3">
                                <x-filament::badge :color="$c['done'] ? 'success' : 'warning'" class="mt-0.5">
                                    {{ $c['done'] ? '✓' : '!' }}
                                </x-filament::badge>
                                <div>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $c[$isDe ? 'title_de' : 'title_en'] }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $c[$isDe ? 'detail_de' : 'detail_en'] }}</p>
                                </div>
                            </div>
                            <x-filament::button size="sm" color="gray" tag="a" href="{{ $item['url'] }}">
                                {{ $isDe ? $item['btn_de'] : $item['btn_en'] }}
                            </x-filament::button>
                        </div>
                    @endforeach

                    <div class="flex items-center justify-between border-t border-gray-200 pt-4 dark:border-zinc-800">
                        <x-filament::button color="gray" wire:click="setStep(2)">
                            ← {{ $isDe ? 'Zurück' : 'Back' }}
                        </x-filament::button>
                        <x-filament::button wire:click="setStep(4)">
                            {{ $isDe ? 'Weiter zur Übersicht →' : 'Continue to Summary →' }}
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endif

        {{-- STEP 4: Summary & Finish --}}
        @if($step === 4)
            <x-filament::section>
                <x-slot name="heading">
                    {{ $isDe ? 'Schritt 4: Abschluss & Checkliste' : 'Step 4: Summary & Checklist' }}
                </x-slot>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach($summary['checks'] as $c)
                        <div class="flex items-start gap-3 rounded-lg border border-gray-200 bg-gray-50/60 p-3.5 dark:border-zinc-800 dark:bg-zinc-900/60">
                            <x-filament::badge :color="$c['done'] ? 'success' : 'gray'" class="mt-0.5">
                                {{ $c['done'] ? '✓' : '·' }}
                            </x-filament::badge>
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $c[$isDe ? 'title_de' : 'title_en'] }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $c[$isDe ? 'detail_de' : 'detail_en'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 flex items-center justify-between border-t border-gray-200 pt-4 dark:border-zinc-800">
                    <x-filament::button color="gray" wire:click="setStep(3)">
                        ← {{ $isDe ? 'Zurück' : 'Back' }}
                    </x-filament::button>
                    <x-filament::button color="success" icon="heroicon-o-check-circle" wire:click="completeOnboarding">
                        {{ $isDe ? 'Ersteinrichtung abschließen & zum Dashboard' : 'Finish Onboarding & Go to Dashboard' }}
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
