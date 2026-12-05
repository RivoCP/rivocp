@php
    $isDe = app()->getLocale() === 'de';
    $summary = $this->summary;
    $permissionOptions = \RivoCP\Dns\Support\CloudflareTokenLinkGenerator::optionsForLocale();
    $deepLink = $this->cloudflareDeepLink;
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Readiness Progress Header --}}
        <x-filament::section>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $isDe ? 'Server-Bereitschaft' : 'Server Readiness' }}: {{ $summary['done_count'] }} / {{ $summary['total_count'] }} ({{ $summary['percent'] }}%)
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $isDe
                            ? 'Richte die wichtigsten Grundlagen für deinen RivoCP-Server Schritt für Schritt ein.'
                            : 'Configure the essential foundations for your RivoCP server step by step.' }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    @if($summary['completed'])
                        <x-filament::button color="gray" size="sm" wire:click="resetOnboarding">
                            {{ $isDe ? 'Banner wieder anzeigen' : 'Show Dashboard Banner' }}
                        </x-filament::button>
                    @endif
                    <x-filament::button color="success" wire:click="completeOnboarding">
                        {{ $isDe ? 'Ersteinrichtung abschließen' : 'Complete Onboarding' }}
                    </x-filament::button>
                </div>
            </div>

            <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                <div class="h-full rounded-full bg-primary-600 transition-all duration-300" style="width: {{ $summary['percent'] }}%"></div>
            </div>

            {{-- Step Pills --}}
            <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach([
                    1 => $isDe ? '1. Cloudflare DNS' : '1. Cloudflare DNS',
                    2 => $isDe ? '2. PHP-FPM & Web' : '2. PHP-FPM & Web',
                    3 => $isDe ? '3. Sicherheit & Tools' : '3. Security & Tools',
                    4 => $isDe ? '4. Übersicht' : '4. Summary',
                ] as $num => $label)
                    <button
                        type="button"
                        wire:click="setStep({{ $num }})"
                        @class([
                            'rounded-lg border px-3 py-2 text-left text-xs font-semibold transition cursor-pointer',
                            'border-primary-500 bg-primary-500/10 text-primary-700 dark:text-primary-300' => $step === $num,
                            'border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5' => $step !== $num,
                        ])
                    >
                        {{ $label }}
                    </button>
                @endforeach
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

                <div class="space-y-5">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-200 mb-1">
                                {{ $isDe ? 'Token-Name bei Cloudflare' : 'Cloudflare Token Name' }}
                            </label>
                            <input type="text" wire:model.live.blur="cfTokenName" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-200 mb-1">
                                {{ $isDe ? 'Zonen-Bereich' : 'Zone Scope' }}
                            </label>
                            <select wire:model.live="cfZoneScope" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
                                <option value="all">{{ $isDe ? 'Alle Zonen (Empfohlen)' : 'All zones (Recommended)' }}</option>
                                <option value="specific">{{ $isDe ? 'Einzelne Zonen (bei CF wählen)' : 'Specific zones (pick in CF)' }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-medium text-gray-700 dark:text-gray-200">
                            {{ $isDe ? 'Benötigte Cloudflare-Berechtigungen:' : 'Required Cloudflare permissions:' }}
                        </p>
                        <div class="grid grid-cols-1 gap-2">
                            @foreach($permissionOptions as $permId => $permLabel)
                                <label class="flex items-center gap-2.5 rounded-lg border border-gray-200 dark:border-white/10 px-3 py-2 text-sm cursor-pointer">
                                    <input type="checkbox" value="{{ $permId }}" wire:model.live="cfPermissions" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
                                    <span>{{ $permLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:0.75rem;">
                        <a href="{{ $deepLink }}" target="_blank" rel="noopener noreferrer"
                           style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;background:#f38020;color:#ffffff;padding:0.5rem 1rem;font-size:0.875rem;font-weight:600;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,0.08);">
                            {{ $isDe ? 'API-Token jetzt bei Cloudflare erstellen' : 'Create API Token at Cloudflare' }}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px;flex-shrink:0;"><path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 0 0 1.06 0l7.22-7.22v5.69a.75.75 0 0 0 1.5 0v-7.5a.75.75 0 0 0-.75-.75h-7.5a.75.75 0 0 0 0 1.5h5.69l-7.22 7.22a.75.75 0 0 0 0 1.06Z" clip-rule="evenodd" /></svg>
                        </a>
                        <a href="{{ \RivoCP\Dns\Support\CloudflareTokenLinkGenerator::DASHBOARD_BASE_URL }}" target="_blank" rel="noopener noreferrer"
                           style="display:inline-flex;align-items:center;gap:0.375rem;border-radius:0.5rem;border:1px solid rgba(128,128,128,0.3);padding:0.45rem 0.85rem;font-size:0.8125rem;font-weight:500;text-decoration:none;">
                            {{ $isDe ? 'Cloudflare Token-Übersicht' : 'Cloudflare Token Overview' }}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px;flex-shrink:0;"><path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 0 0 1.06 0l7.22-7.22v5.69a.75.75 0 0 0 1.5 0v-7.5a.75.75 0 0 0-.75-.75h-7.5a.75.75 0 0 0 0 1.5h5.69l-7.22 7.22a.75.75 0 0 0 0 1.06Z" clip-rule="evenodd" /></svg>
                        </a>
                    </div>

                    <hr class="border-gray-200 dark:border-white/10" />

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-200 mb-1">Provider Name</label>
                            <input type="text" wire:model="cfProviderName" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-200 mb-1">Cloudflare API Token</label>
                            <input type="password" wire:model="cfApiToken" placeholder="cf_..." class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-200 mb-1">Account ID ({{ $isDe ? 'optional' : 'optional' }})</label>
                            <input type="text" wire:model.live.blur="cfAccountId" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                            <input type="checkbox" wire:model="cfDefaultProxied" class="rounded border-gray-300 text-primary-600" />
                            <span>{{ $isDe ? 'A/AAAA/CNAME standardmäßig über Cloudflare proxyn' : 'Proxy A/AAAA/CNAME through Cloudflare by default' }}</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <x-filament::button wire:click="saveCloudflareProvider">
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

                <div class="space-y-4">
                    <div class="rounded-lg border border-gray-200 dark:border-white/10 p-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold">{{ $summary['checks']['php_versions'][$isDe ? 'title_de' : 'title_en'] }}</p>
                            <p class="text-xs text-gray-500">{{ $summary['checks']['php_versions'][$isDe ? 'detail_de' : 'detail_en'] }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-filament::button wire:click="detectPhpVersions">
                                {{ $isDe ? 'PHP-Versionen automatisch erkennen' : 'Auto-Detect PHP Versions' }}
                            </x-filament::button>
                            <x-filament::button color="gray" tag="a" href="/admin/server-phps">
                                {{ $isDe ? 'PHP-Versionen öffnen' : 'Open PHP Versions' }}
                            </x-filament::button>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <x-filament::button color="gray" wire:click="setStep(1)">← {{ $isDe ? 'Zurück' : 'Back' }}</x-filament::button>
                        <x-filament::button wire:click="setStep(3)">{{ $isDe ? 'Weiter →' : 'Next →' }}</x-filament::button>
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
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 dark:border-white/10 p-4">
                            <div class="flex items-center gap-3">
                                <span @class([
                                    'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold',
                                    'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' => $c['done'],
                                    'bg-amber-500/15 text-amber-600 dark:text-amber-400' => ! $c['done'],
                                ])>
                                    {{ $c['done'] ? '✓' : '!' }}
                                </span>
                                <div>
                                    <p class="text-sm font-semibold">{{ $c[$isDe ? 'title_de' : 'title_en'] }}</p>
                                    <p class="text-xs text-gray-500">{{ $c[$isDe ? 'detail_de' : 'detail_en'] }}</p>
                                </div>
                            </div>
                            <x-filament::button size="sm" color="gray" tag="a" href="{{ $item['url'] }}">
                                {{ $isDe ? $item['btn_de'] : $item['btn_en'] }}
                            </x-filament::button>
                        </div>
                    @endforeach

                    <div class="flex justify-between pt-2">
                        <x-filament::button color="gray" wire:click="setStep(2)">← {{ $isDe ? 'Zurück' : 'Back' }}</x-filament::button>
                        <x-filament::button wire:click="setStep(4)">{{ $isDe ? 'Weiter zur Übersicht →' : 'Continue to Summary →' }}</x-filament::button>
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
                        <div class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-white/10 p-3">
                            <span @class([
                                'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' => $c['done'],
                                'bg-gray-200 dark:bg-gray-800 text-gray-500' => ! $c['done'],
                            ])>
                                {{ $c['done'] ? '✓' : '·' }}
                            </span>
                            <div>
                                <p class="text-sm font-medium">{{ $c[$isDe ? 'title_de' : 'title_en'] }}</p>
                                <p class="text-xs text-gray-500">{{ $c[$isDe ? 'detail_de' : 'detail_en'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 flex justify-between">
                    <x-filament::button color="gray" wire:click="setStep(3)">← {{ $isDe ? 'Zurück' : 'Back' }}</x-filament::button>
                    <x-filament::button color="success" wire:click="completeOnboarding">
                        {{ $isDe ? 'Ersteinrichtung abschließen & zum Dashboard' : 'Finish Onboarding & Go to Dashboard' }}
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
