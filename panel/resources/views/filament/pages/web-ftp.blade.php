@php use App\Support\RivoLang; @endphp

<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 px-5 py-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    @if ($isInstalled && $activeUrl)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                            <i class="fa-solid fa-circle-check"></i> {{ RivoLang::label('WebFTP aktiv', 'WebFTP Active') }}
                        </span>
                        <code class="text-xs font-mono text-gray-600 dark:text-gray-300">{{ $activeUrl }}</code>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-300">
                            <i class="fa-solid fa-folder-plus"></i> {{ RivoLang::label('Noch nicht bereitgestellt — Standard-Subdomain webftp vorbereitet', 'Not provisioned yet — default webftp subdomain ready') }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ RivoLang::label('Browser-Dateimanager mit isoliertem Website-Chroot und 1-Klick-SSO direkt aus jeder Website.', 'Browser file manager with per-website chroot isolation and 1-click SSO from every website.') }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if ($isInstalled && $activeUrl)
                    <x-filament::button tag="a" :href="$activeUrl" target="_blank" rel="noopener noreferrer" icon="heroicon-o-arrow-top-right-on-square">
                        {{ RivoLang::label('WebFTP öffnen', 'Open WebFTP') }}
                    </x-filament::button>
                    <x-filament::button type="button" color="warning" wire:click="rotateSecret" icon="heroicon-o-key">
                        {{ RivoLang::label('SSO-Secret rotieren', 'Rotate SSO Secret') }}
                    </x-filament::button>
                @endif
            </div>
        </div>

        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-check">
                    {{ $isInstalled
                        ? RivoLang::label('WebFTP-Einstellungen speichern', 'Save WebFTP Settings')
                        : RivoLang::label('WebFTP jetzt einrichten & speichern', 'Provision & Save WebFTP') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
