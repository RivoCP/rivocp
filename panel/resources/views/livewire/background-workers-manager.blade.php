<div class="space-y-4">
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-3">
        <div class="text-xs font-semibold text-gray-900 dark:text-white">Neuen Hintergrund-Worker / Daemon anlegen (systemd)</div>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Bezeichnung</label>
                <input type="text" wire:model="name" placeholder="z. B. Laravel Queue Worker" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Arbeitsverzeichnis</label>
                <input type="text" wire:model="workingDir" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Start-Befehl</label>
                <input type="text" wire:model="command" placeholder="php artisan queue:work --sleep=3 --tries=3" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                <input type="checkbox" wire:model="autoRestart" class="rounded border-gray-300 text-primary-600" />
                <span>Automatisch bei Absturz neu starten (<code>Restart=always</code>)</span>
            </label>
            <x-filament::button size="sm" color="success" wire:click="createWorker">
                Worker erstellen &amp; starten
            </x-filament::button>
        </div>
    </div>

    @if($workers->isNotEmpty())
        <div class="space-y-2">
            @foreach($workers as $w)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-3.5 text-xs">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $w->name }}</span>
                            <x-filament::badge :color="$w->status === 'running' ? 'success' : ($w->status === 'stopped' ? 'gray' : 'warning')">
                                {{ $w->status }}
                            </x-filament::badge>
                        </div>
                        <div class="mt-0.5 font-mono text-[11px] text-gray-500 truncate">{{ $w->command }}</div>
                        <div class="text-[11px] text-gray-400">User: <code>{{ $w->system_user }}</code> · Dir: <code>{{ $w->working_dir }}</code> · Unit: <code>rivocp-worker-{{ $w->slug }}</code></div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <x-filament::button size="xs" color="success" outlined wire:click="controlWorker({{ $w->id }}, 'running')">Start / Neustart</x-filament::button>
                        <x-filament::button size="xs" color="gray" outlined wire:click="controlWorker({{ $w->id }}, 'stopped')">Stop</x-filament::button>
                        <x-filament::button size="xs" color="danger" outlined wire:click="controlWorker({{ $w->id }}, 'delete')" wire:confirm="Worker {{ $w->name }} löschen?">Löschen</x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
