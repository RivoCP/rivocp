<div class="space-y-4">
    <div style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:16px;">
        <div style="flex:1 1 220px;max-width:340px;">
            <label class="block text-xs font-medium mb-1">Subdomain-Präfix</label>
            <x-filament::input.wrapper>
                <x-filament::input type="text" wire:model="stagingSubdomain" placeholder="staging" />
            </x-filament::input.wrapper>
        </div>

        <label style="display:inline-flex;align-items:center;gap:8px;padding-bottom:8px;cursor:pointer;" class="text-xs text-gray-700 dark:text-gray-300">
            <x-filament::input.checkbox wire:model="noindexEnabled" />
            <span><code>X-Robots-Tag: noindex</code> aktiv (Suchmaschinen sperren)</span>
        </label>

        <div style="margin-left:auto;padding-bottom:2px;">
            <x-filament::button size="sm" color="primary" icon="heroicon-m-document-duplicate" wire:click="createStaging">
                Staging klonen
            </x-filament::button>
        </div>
    </div>

    @if($clones->isNotEmpty())
        <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
            @foreach($clones as $c)
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span class="font-mono font-semibold text-gray-900 dark:text-white">{{ $c->staging_domain }}</span>
                            <x-filament::badge :color="$c->status === 'ready' ? 'success' : 'warning'" size="sm">{{ $c->status }}</x-filament::badge>
                            @if($c->noindex_enabled === 'y')<x-filament::badge color="gray" size="sm">noindex</x-filament::badge>@endif
                        </div>
                        <div class="mt-0.5 font-mono text-gray-500" style="font-size:11px;">{{ $c->staging_docroot }}</div>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                        <x-filament::button size="xs" color="gray" outlined wire:click="syncToStaging({{ $c->id }})">Live → Staging</x-filament::button>
                        <x-filament::button size="xs" color="warning" wire:click="promoteToLive({{ $c->id }})" wire:confirm="Änderungen von {{ $c->staging_domain }} jetzt auf Live ({{ $c->source_domain }}) übertragen?">Staging → Live</x-filament::button>
                        <x-filament::button size="xs" color="danger" outlined wire:click="deleteStaging({{ $c->id }})" wire:confirm="Staging {{ $c->staging_domain }} endgültig löschen?">Löschen</x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
