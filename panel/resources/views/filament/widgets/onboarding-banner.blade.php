@php
    $isDe = app()->getLocale() === 'de';
    $summary = $this->summary;
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-primary-500/15 px-2.5 py-0.5 text-xs font-semibold text-primary-700 dark:text-primary-300">
                        {{ $isDe ? 'Ersteinrichtung' : 'First-Start Setup' }} · {{ $summary['done_count'] }}/{{ $summary['total_count'] }}
                    </span>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                        {{ $isDe ? 'Willkommen bei RivoCP — richte die wichtigsten Grundlagen ein' : 'Welcome to RivoCP — complete your essential server setup' }}
                    </h3>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $isDe
                        ? 'Cloudflare DNS (inkl. Rechte-Generator), Admin-2FA, PHP-FPM-Erkennung, Beszel Monitoring, Turnstile & Offsite-Backups.'
                        : 'Cloudflare DNS (with token generator), Admin 2FA, PHP-FPM discovery, Beszel Monitoring, Turnstile & offsite backups.' }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <x-filament::button tag="a" href="/admin/onboarding">
                    {{ $isDe ? 'Ersteinrichtung starten →' : 'Start Setup Wizard →' }}
                </x-filament::button>
                <x-filament::button color="gray" size="sm" wire:click="dismiss">
                    {{ $isDe ? 'Ausblenden' : 'Dismiss' }}
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
