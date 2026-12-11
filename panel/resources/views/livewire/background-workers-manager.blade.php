<div class="space-y-4">
    <div class="space-y-3">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
            <div>
                <label class="block text-xs font-medium mb-1">Bezeichnung</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="name" placeholder="z. B. Laravel Queue Worker" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Arbeitsverzeichnis</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="workingDir" />
                </x-filament::input.wrapper>
            </div>
            <div style="grid-column:1 / -1;">
                <label class="block text-xs font-medium mb-1">Start-Befehl (systemd)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="command" placeholder="php artisan queue:work --sleep=3 --tries=3" />
                </x-filament::input.wrapper>
            </div>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;" class="text-xs text-gray-700 dark:text-gray-300">
                <x-filament::input.checkbox wire:model="autoRestart" />
                <span>Automatisch bei Absturz neu starten (<code>Restart=always</code>)</span>
            </label>
            <x-filament::button size="sm" color="primary" icon="heroicon-m-play" wire:click="createWorker">
                Worker erstellen &amp; starten
            </x-filament::button>
        </div>
    </div>

    @if($workers->isNotEmpty())
        <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
            @foreach($workers as $w)
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                    <div class="min-w-0">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $w->name }}</span>
                            <x-filament::badge :color="$w->status === 'running' ? 'success' : ($w->status === 'stopped' ? 'gray' : 'warning')" size="sm">
                                {{ $w->status }}
                            </x-filament::badge>
                        </div>
                        <div class="mt-0.5 font-mono text-gray-500 truncate" style="font-size:11px;">{{ $w->command }}</div>
                        <div class="text-gray-400" style="font-size:11px;">User: <code>{{ $w->system_user }}</code> · Dir: <code>{{ $w->working_dir }}</code> · Unit: <code>rivocp-worker-{{ $w->slug }}</code></div>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                        <x-filament::button size="xs" color="success" outlined wire:click="controlWorker({{ $w->id }}, 'running')">Start / Neustart</x-filament::button>
                        <x-filament::button size="xs" color="gray" outlined wire:click="controlWorker({{ $w->id }}, 'stopped')">Stop</x-filament::button>
                        <x-filament::button size="xs" color="danger" outlined wire:click="controlWorker({{ $w->id }}, 'delete')" wire:confirm="Worker {{ $w->name }} löschen?">Löschen</x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
