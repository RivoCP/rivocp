<x-filament-panels::page>
    @if ($isConfigured && $ssoUrl)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm text-gray-500 dark:text-gray-400">
                <p>Verbunden mit Beszel Monitoring Hub • Öffentliche Registrierung deaktiviert (nur RivoCP-Admins).</p>
                @if ($beszelLoginEmail !== '')
                    <p class="mt-0.5 text-xs">
                        Beszel Login-E-Mail: <code class="rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 font-mono text-gray-800 dark:text-gray-200">{{ $beszelLoginEmail }}</code>
                        · <a href="{{ \App\Filament\Pages\UserProfile::getUrl() }}" class="underline hover:text-primary-600">E-Mail im Profil ändern</a>
                    </p>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <x-filament::button type="button" color="gray" wire:click="syncUsers" icon="heroicon-o-arrow-path">
                    RivoCP-Nutzer synchronisieren
                </x-filament::button>
                <x-filament::button tag="a" :href="$ssoUrl" target="_blank" rel="noopener noreferrer" icon="heroicon-o-arrow-top-right-on-square">
                    In neuem Tab öffnen (SSO)
                </x-filament::button>
            </div>
        </div>

        @if ($embedEnabled)
            <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                <iframe
                    src="{{ $ssoUrl }}"
                    title="Beszel Monitoring Hub"
                    class="w-full"
                    style="height: 78vh; border: 0;"
                    sandbox="allow-same-origin allow-scripts allow-forms allow-popups"
                    referrerpolicy="no-referrer"
                ></iframe>
            </div>
        @endif
    @else
        <x-filament::section>
            <x-slot name="heading">Beszel Monitoring noch nicht aktiviert</x-slot>
            <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                Aktiviere Beszel unter <strong>System → SnappyMail &amp; Beszel SSO</strong> oder installiere es direkt über den RivoCP AutoInstaller (<code>--beszel</code>).
            </p>
            <x-filament::button tag="a" :href="\App\Filament\Pages\IntegratedServicesPage::getUrl()" icon="heroicon-o-cog-6-tooth">
                Jetzt konfigurieren
            </x-filament::button>
        </x-filament::section>
    @endif
</x-filament-panels::page>
