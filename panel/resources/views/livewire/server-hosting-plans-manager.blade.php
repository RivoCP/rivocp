<div class="space-y-4">
    <div class="space-y-3">
        <div class="text-xs font-semibold text-gray-900 dark:text-white">Neuen Hosting-Tarif / Account-Plan anlegen</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;">
            <div style="grid-column:span 2 / span 2;">
                <label class="block text-xs font-medium mb-1">Tarifname</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="name" placeholder="z. B. Pro Hosting" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Speicher (MB)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="diskQuotaMb" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Max. Domains</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="maxWebDomains" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Max. DBs</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="maxDatabases" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Warnung ab (%)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model="quotaWarnPct" />
                </x-filament::input.wrapper>
            </div>
        </div>
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding-top:4px;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:16px;" class="text-xs text-gray-700 dark:text-gray-300">
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="allowWebTerminal" /> Web-Terminal</label>
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="allowWorkers" /> Hintergrund-Worker</label>
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="allowPython" /> Python Apps</label>
            </div>
            <x-filament::button size="sm" color="primary" wire:click="createPlan">
                Tarif speichern
            </x-filament::button>
        </div>
    </div>

    <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:14px;display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px;">
        @foreach($plans as $plan)
            <div style="display:flex;flex-direction:column;justify-content:space-between;gap:10px;padding:12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                <div>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $plan->name }}</span>
                        <x-filament::badge color="info" size="sm">{{ round($plan->disk_quota_mb / 1024, 1) }} GB</x-filament::badge>
                    </div>
                    <div class="mt-2 space-y-1 text-gray-600 dark:text-gray-300">
                        <div>Domains: <strong>{{ $plan->max_web_domains }}</strong> · DBs: <strong>{{ $plan->max_databases }}</strong> · Postfächer: <strong>{{ $plan->max_mailboxes }}</strong></div>
                        <div>Quota-Warnung ab <strong>{{ $plan->quota_warn_pct }}%</strong></div>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:8px;">
                        @if($plan->allow_web_terminal === 'y')<x-filament::badge color="success" size="sm">Terminal</x-filament::badge>@endif
                        @if($plan->allow_workers === 'y')<x-filament::badge color="success" size="sm">Worker</x-filament::badge>@endif
                        @if($plan->allow_python === 'y')<x-filament::badge color="success" size="sm">Python</x-filament::badge>@endif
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
