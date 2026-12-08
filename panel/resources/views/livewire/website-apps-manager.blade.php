<div class="space-y-4">
    <style>
        .rivo-app-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 0.75rem; }
        @media (min-width: 768px) { .rivo-app-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .rivo-app-card {
            display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem;
            padding: 1rem; border-radius: 0.625rem;
            border: 1px solid #e2e8f0; background: #ffffff;
        }
        .dark .rivo-app-card { border-color: rgba(255,255,255,0.1); background: rgba(15, 23, 42, 0.55); }
    </style>

    <div>
        <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
            1-Klick App-Installer für {{ $record->domain }}
        </h4>
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Installiert ausgewählte Open-Source-Webanwendungen direkt in das Webverzeichnis dieser Domain.
        </p>
    </div>

    <div class="rivo-app-grid">
        @foreach ($apps as $app)
            <div class="rivo-app-card">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 font-semibold text-sm text-gray-900 dark:text-white">
                            <i class="{{ $app['icon'] }} text-primary-600 dark:text-primary-400"></i>
                            <span>{{ $app['name'] }}</span>
                        </div>
                        <x-filament::badge color="gray">{{ $app['php'] }}</x-filament::badge>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $app['description'] }}
                    </p>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-gray-200/70 dark:border-white/10">
                    <span class="text-[11px] text-gray-400">{{ $app['category'] }}</span>
                    <x-filament::button
                        type="button"
                        size="xs"
                        wire:click="installApp('{{ $app['id'] }}')"
                        icon="heroicon-o-arrow-down-tray"
                    >
                        Installieren
                    </x-filament::button>
                </div>
            </div>
        @endforeach
    </div>
</div>
