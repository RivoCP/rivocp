<div class="space-y-4">
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-3">
        <div class="text-xs font-semibold text-gray-900 dark:text-white">Neue 1-Klick Staging-Umgebung anlegen</div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Subdomain-Präfix</label>
                <input type="text" wire:model="stagingSubdomain" placeholder="staging" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer pb-1.5">
                <input type="checkbox" wire:model="noindexEnabled" class="rounded" />
                <span><code>X-Robots-Tag: noindex</code> aktiv</span>
            </label>
            <div class="text-right">
                <x-filament::button size="sm" color="primary" wire:click="createStaging">
                    Staging klonen
                </x-filament::button>
            </div>
        </div>
    </div>

    @if($clones->isNotEmpty())
        <div class="space-y-2">
            @foreach($clones as $c)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-3.5 text-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-semibold text-gray-900 dark:text-white">{{ $c->staging_domain }}</span>
                            <x-filament::badge :color="$c->status === 'ready' ? 'success' : 'warning'">{{ $c->status }}</x-filament::badge>
                            @if($c->noindex_enabled === 'y')<x-filament::badge color="gray">noindex</x-filament::badge>@endif
                        </div>
                        <div class="mt-0.5 font-mono text-[11px] text-gray-500">{{ $c->staging_docroot }}</div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-filament::button size="xs" color="gray" outlined wire:click="syncToStaging({{ $c->id }})">Live → Staging</x-filament::button>
                        <x-filament::button size="xs" color="warning" wire:click="promoteToLive({{ $c->id }})" wire:confirm="Änderungen von {{ $c->staging_domain }} jetzt auf Live ({{ $c->source_domain }}) übertragen?">Staging → Live</x-filament::button>
                        <x-filament::button size="xs" color="danger" outlined wire:click="deleteStaging({{ $c->id }})" wire:confirm="Staging {{ $c->staging_domain }} endgültig löschen?">Löschen</x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
