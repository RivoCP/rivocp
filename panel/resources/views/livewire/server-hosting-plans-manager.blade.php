<div class="space-y-4">
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-3">
        <div class="text-xs font-semibold text-gray-900 dark:text-white">Neuen Hosting-Tarif / Account-Plan anlegen</div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tarifname</label>
                <input type="text" wire:model="name" placeholder="z. B. Pro Hosting" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Speicher (MB)</label>
                <input type="number" wire:model="diskQuotaMb" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Max. Domains</label>
                <input type="number" wire:model="maxWebDomains" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Max. DBs</label>
                <input type="number" wire:model="maxDatabases" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Warnung ab (%)</label>
                <input type="number" wire:model="quotaWarnPct" class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <div class="flex flex-wrap items-center gap-4 text-xs text-gray-700 dark:text-gray-300">
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" wire:model="allowWebTerminal" class="rounded" /> Web-Terminal</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" wire:model="allowWorkers" class="rounded" /> Hintergrund-Worker</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" wire:model="allowPython" class="rounded" /> Python Apps</label>
            </div>
            <x-filament::button size="sm" color="success" wire:click="createPlan">
                Tarif speichern
            </x-filament::button>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        @foreach($plans as $plan)
            <div class="flex flex-col justify-between rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/40 p-4 space-y-3 text-xs">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $plan->name }}</span>
                        <x-filament::badge color="info">{{ round($plan->disk_quota_mb / 1024, 1) }} GB</x-filament::badge>
                    </div>
                    <div class="mt-2 space-y-1 text-gray-600 dark:text-gray-300">
                        <div>Domains: <strong>{{ $plan->max_web_domains }}</strong> · DBs: <strong>{{ $plan->max_databases }}</strong> · Postfächer: <strong>{{ $plan->max_mailboxes }}</strong></div>
                        <div>Quota-Warnung ab <strong>{{ $plan->quota_warn_pct }}%</strong></div>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-1">
                        @if($plan->allow_web_terminal === 'y')<x-filament::badge color="success">Terminal</x-filament::badge>@endif
                        @if($plan->allow_workers === 'y')<x-filament::badge color="success">Worker</x-filament::badge>@endif
                        @if($plan->allow_python === 'y')<x-filament::badge color="success">Python</x-filament::badge>@endif
                    </div>
                </div>
                <div>
                    <x-filament::button size="xs" color="danger" outlined wire:click="deletePlan({{ $plan->id }})" wire:confirm="Tarif {{ $plan->name }} löschen?">
                        Entfernen
                    </x-filament::button>
                </div>
            </div>
        @endforeach
    </div>
</div>
