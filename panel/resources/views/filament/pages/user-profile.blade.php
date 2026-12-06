@php use App\Support\RivoLang; @endphp

<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-check">
                    {{ RivoLang::label('Profil speichern', 'Save Profile') }}
                </x-filament::button>
            </div>
        </form>

        <x-filament::section id="two-factor">
            <x-slot name="heading">
                {{ RivoLang::label('Zwei-Faktor-Authentifizierung (TOTP)', 'Two-Factor Authentication (TOTP)') }}
            </x-slot>
            <x-slot name="description">
                {{ RivoLang::label('Schütze dein Konto mit einer RFC-6238-Authenticator-App (Aegis, 1Password, Bitwarden, Google Authenticator).', 'Protect your account with an RFC 6238 authenticator app (Aegis, 1Password, Bitwarden, Google Authenticator).') }}
            </x-slot>

            @if($totpEnabled)
                <div class="space-y-4">
                    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                        {{ RivoLang::label('2FA (TOTP) ist für dieses Konto aktiv', '2FA (TOTP) is active on this account') }}
                    </div>

                    @if(!empty($recoveryCodes))
                        <div class="rounded-lg border border-amber-500/30 bg-amber-500/10 p-4">
                            <p class="text-sm font-semibold text-amber-800 dark:text-amber-300 mb-2">
                                {{ RivoLang::label('Einmal-Wiederherstellungscodes (werden nur einmal angezeigt — jetzt sichern!):', 'Single-use Recovery Codes (shown once — save them now!):') }}
                            </p>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 font-mono text-xs">
                                @foreach($recoveryCodes as $code)
                                    <code class="rounded bg-white/80 dark:bg-gray-900 px-2 py-1 text-center">{{ $code }}</code>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <x-filament::button color="danger" wire:click="disableTotp">
                            {{ RivoLang::label('2FA deaktivieren', 'Disable 2FA') }}
                        </x-filament::button>
                    </div>
                </div>
            @elseif($pendingTotpSecret !== '')
                <div class="space-y-4">
                    <div class="rounded-lg border border-gray-200 dark:border-white/10 p-4 space-y-2 text-sm">
                        <p><strong>{{ RivoLang::label('Geheimschlüssel:', 'Secret Key:') }}</strong> <code class="font-mono text-sky-600 dark:text-sky-400">{{ $pendingTotpSecret }}</code></p>
                        <p class="text-xs text-gray-500 break-all"><strong>OTPAuth URI:</strong> <code>{{ $pendingTotpUrl }}</code></p>
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">{{ RivoLang::label('6-stelligen Code bestätigen', 'Confirm 6-digit code') }}</label>
                            <input type="text" wire:model="totpConfirmCode" placeholder="123456" class="rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 py-2 text-sm" />
                        </div>
                        <x-filament::button wire:click="confirmTotpSetup">
                            {{ RivoLang::label('Prüfen & 2FA aktivieren', 'Verify & Enable 2FA') }}
                        </x-filament::button>
                    </div>
                </div>
            @else
                <x-filament::button wire:click="startTotpSetup">
                    {{ RivoLang::label('Authenticator-App einrichten (TOTP)', 'Set up Authenticator App (TOTP)') }}
                </x-filament::button>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
