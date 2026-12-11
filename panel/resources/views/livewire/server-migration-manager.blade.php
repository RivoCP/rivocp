<div class="space-y-4">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
        <div>
            <label class="block text-xs font-medium mb-1">Quell-Format / Konverter</label>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model="sourceFormat">
                    @foreach($formats as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
        <div>
            <label class="block text-xs font-medium mb-1">Quellpfad auf dem Server</label>
            <x-filament::input.wrapper>
                <x-filament::input type="text" wire:model="sourcePath" placeholder="/var/backup/migration.tar.gz" />
            </x-filament::input.wrapper>
        </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px;" class="text-xs text-gray-700 dark:text-gray-300">
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importWeb" /> Websites</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importDb" /> Datenbanken</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importMail" /> Postfächer</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><x-filament::input.checkbox wire:model="importDns" /> DNS-Zonen</label>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;" class="font-semibold text-primary-600 dark:text-primary-400"><x-filament::input.checkbox wire:model="dryRun" /> Dry-Run (nur prüfen)</label>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            <x-filament::button size="sm" color="gray" outlined wire:click="analyzeSource">
                Quelle analysieren
            </x-filament::button>
            <x-filament::button size="sm" color="primary" wire:click="startMigration" wire:confirm="Migrations-Job jetzt über rivocpd einreihen?">
                {{ $dryRun ? 'Dry-Run starten' : 'Migration ausführen' }}
            </x-filament::button>
        </div>
    </div>

    @if($previewPlan)
        <div style="padding:12px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);" class="text-xs space-y-1.5">
            <div class="font-semibold">Analyse-Ergebnis (<code>{{ $previewPlan['format'] }}</code>):</div>
            <div class="font-mono text-gray-600 dark:text-gray-400" style="font-size:11px;">
                Web-Roots: {{ $previewPlan['items']['web_roots'] }} · SQL-Dumps: {{ $previewPlan['items']['sql_dumps'] }} · Maildirs: {{ $previewPlan['items']['maildirs'] }} · DNS-Zonen: {{ $previewPlan['items']['dns_zones'] }}
            </div>
            @foreach($previewPlan['notes'] as $note)
                <div class="text-gray-500">• {{ $note }}</div>
            @endforeach
        </div>
    @endif

    @if($jobs->isNotEmpty())
        <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
            <div class="text-xs font-semibold text-gray-700 dark:text-gray-300">Migrations-Verlauf</div>
            @foreach($jobs as $job)
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                    <div>
                        <span class="font-mono">{{ $job->source_path }}</span>
                        <span class="text-gray-500 ml-1">({{ $job->source_format }}{{ $job->dry_run ? ', Dry-Run' : '' }})</span>
                    </div>
                    <x-filament::badge size="sm" :color="$job->status === 'completed' ? 'success' : ($job->status === 'failed' ? 'danger' : 'gray')">{{ $job->status }}</x-filament::badge>
                </div>
            @endforeach
        </div>
    @endif
</div>
