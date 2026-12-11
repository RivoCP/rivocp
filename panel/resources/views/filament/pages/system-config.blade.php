<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                Cloudflare Turnstile (Login Bot Protection)
            </x-slot>
            <x-slot name="description">
                Protect the RivoCP Sign-In screen with privacy-first Cloudflare Turnstile bot verification. Secret keys are encrypted at rest and verified server-side via Siteverify.
            </x-slot>

            <form wire:submit="saveTurnstile" class="space-y-4">
                <div class="flex items-center gap-3">
                    <input
                        id="turnstile_enabled"
                        type="checkbox"
                        wire:model="turnstileEnabled"
                        class="h-4 w-4 rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                    />
                    <label for="turnstile_enabled" class="text-sm font-medium">
                        Enable Cloudflare Turnstile on Login Page
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="turnstile_site_key" class="block text-sm font-medium mb-1">Site Key</label>
                        <input
                            id="turnstile_site_key"
                            type="text"
                            wire:model="turnstileSiteKey"
                            placeholder="0x4AAAAAAA..."
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm font-mono"
                        />
                    </div>

                    <div>
                        <label for="turnstile_secret_key" class="block text-sm font-medium mb-1">
                            Secret Key (encrypted at rest)
                            @if($turnstileHasSecret)
                                <span class="text-xs text-emerald-600 dark:text-emerald-400">• Configured</span>
                            @endif
                        </label>
                        <input
                            id="turnstile_secret_key"
                            type="password"
                            wire:model="turnstileSecretKey"
                            placeholder="{{ $turnstileHasSecret ? 'Leave blank to keep existing secret' : '0x4AAAAAAA...' }}"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm font-mono"
                        />
                    </div>

                    <div>
                        <label for="turnstile_hostnames" class="block text-sm font-medium mb-1">
                            Allowed Hostnames (comma-separated)
                        </label>
                        <input
                            id="turnstile_hostnames"
                            type="text"
                            wire:model="turnstileAllowedHostnames"
                            placeholder="panel.drloki.fun, drloki.fun"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm font-mono"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="turnstile_theme" class="block text-sm font-medium mb-1">Widget Theme</label>
                            <select
                                id="turnstile_theme"
                                wire:model="turnstileTheme"
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                            >
                                <option value="auto">Auto</option>
                                <option value="light">Light</option>
                                <option value="dark">Dark</option>
                            </select>
                        </div>
                        <div>
                            <label for="turnstile_mode" class="block text-sm font-medium mb-1">Widget Mode</label>
                            <select
                                id="turnstile_mode"
                                wire:model="turnstileMode"
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                            >
                                <option value="managed">Managed (Recommended)</option>
                                <option value="non-interactive">Non-Interactive</option>
                                <option value="invisible">Invisible</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div>
                    <x-filament::button type="submit">
                        Save Turnstile Settings
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                {{ \App\Support\RivoLang::label('Globale System- & Panel-Konfiguration (INI)', 'Global System / Interface Configuration (INI)') }}
            </x-slot>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <textarea
                        id="sys_ini_config"
                        wire:model="config"
                        rows="20"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 p-3 font-mono text-xs"
                    ></textarea>
                </div>

                <div>
                    <x-filament::button type="submit">
                        Save Configuration
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>
