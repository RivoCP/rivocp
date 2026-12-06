@php use App\Support\RivoLang; @endphp

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Per-User / Per-Website Chrooted WebFTP Launcher (Tenant-Isolated) --}}
        <x-filament::section>
            <x-slot name="heading">
                {{ RivoLang::label('Meine Websites im WebFTP öffnen', 'Open My Websites in WebFTP') }}
            </x-slot>
            <x-slot name="description">
                {{ RivoLang::label('Jeder Benutzer sieht ausschließlich seine eigenen Websites. Der 1-Klick-SSO-Start sperrt den Zugriff strikt in das jeweilige Website-Verzeichnis (Chroot).', 'Each user strictly sees only their own websites. 1-click SSO locks access strictly inside the selected website directory (chroot).') }}
            </x-slot>

            @if (! $isInstalled)
                <div class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
                    <i class="fa-solid fa-circle-info mr-1.5"></i>
                    {{ $isAdmin
                        ? RivoLang::label('WebFTP ist noch nicht aktiviert — richte es unten unter „WebFTP-Serverkonfiguration“ mit einem Klick ein.', 'WebFTP is not active yet — configure and enable it below.')
                        : RivoLang::label('WebFTP wurde vom Administrator noch nicht aktiviert.', 'WebFTP has not been enabled by the administrator yet.') }}
                </div>
            @elseif (empty($websites))
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    {{ RivoLang::label('Dir sind aktuell keine Websites zugeordnet.', 'No websites are currently assigned to your account.') }}
                </div>
            @else
                <div class="divide-y divide-gray-200 dark:divide-white/10 rounded-lg border border-gray-200 dark:border-white/10">
                    @foreach ($websites as $site)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-500/10 text-primary-600 dark:text-primary-400">
                                    <i class="fa-solid fa-folder-open"></i>
                                </span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-sm text-gray-900 dark:text-white">{{ $site['domain'] }}</span>
                                        @if ($site['active'])
                                            <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                                {{ RivoLang::label('Aktiv', 'Active') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-gray-500/15 px-2 py-0.5 text-[11px] font-semibold text-gray-600 dark:text-gray-400">
                                                {{ RivoLang::label('Inaktiv', 'Inactive') }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 font-mono">
                                        {{ $isAdmin && $site['document_root'] !== '' ? $site['document_root'] : '/web (Chroot-isoliert)' }}
                                    </p>
                                </div>
                            </div>

                            <x-filament::button
                                type="button"
                                size="sm"
                                wire:click="openWebsiteWebFtp({{ $site['domain_id'] }})"
                                icon="heroicon-o-arrow-top-right-on-square"
                            >
                                {{ RivoLang::label('WebFTP öffnen (SSO)', 'Open WebFTP (SSO)') }}
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>

        {{-- Admin-Only Server & Subdomain Configuration --}}
        @if ($isAdmin)
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                            {{ RivoLang::label('WebFTP-Serverkonfiguration (Admin)', 'WebFTP Server Configuration (Admin)') }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            @if ($isInstalled && $activeUrl)
                                {{ RivoLang::label('Aktiv unter:', 'Active at:') }} <code class="font-mono">{{ $activeUrl }}</code>
                            @else
                                {{ RivoLang::label('Standard-Subdomain webftp.<domain> — jederzeit änderbar.', 'Default subdomain webftp.<domain> — customizable anytime.') }}
                            @endif
                        </p>
                    </div>

                    @if ($isInstalled)
                        <x-filament::button type="button" size="sm" color="warning" wire:click="rotateSecret" icon="heroicon-o-key">
                            {{ RivoLang::label('SSO-Secret rotieren', 'Rotate SSO Secret') }}
                        </x-filament::button>
                    @endif
                </div>

                <form wire:submit="save" class="space-y-4">
                    {{ $this->form }}

                    <div class="flex justify-end">
                        <x-filament::button type="submit" icon="heroicon-o-check">
                            {{ $isInstalled
                                ? RivoLang::label('Konfiguration speichern', 'Save Configuration')
                                : RivoLang::label('WebFTP aktivieren & speichern', 'Enable & Save WebFTP') }}
                        </x-filament::button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-filament-panels::page>
