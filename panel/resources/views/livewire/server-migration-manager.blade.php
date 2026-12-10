<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Quell-Format / Konverter</label>
            <select wire:model="sourceFormat" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3 py-2 text-xs">
                @foreach($formats as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Quellpfad auf dem Server</label>
            <input type="text" wire:model="sourcePath" placeholder="/var/backup/migration.tar.gz" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3 py-2 font-mono text-xs" />
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-4 text-xs text-gray-700 dark:text-gray-300">
        <label class="inline-flex items-center gap-1.5"><input type="checkbox" wire:model="importWeb" class="rounded" /> Websites</label>
        <label class="inline-flex items-center gap-1.5"><input type="checkbox" wire:model="importDb" class="rounded" /> Datenbanken</label>
        <label class="inline-flex items-center gap-1.5"><input type="checkbox" wire:model="importMail" class="rounded" /> Postfächer</label>
        <label class="inline-flex items-center gap-1.5"><input type="checkbox" wire:model="importDns" class="rounded" /> DNS-Zonen</label>
        <label class="inline-flex items-center gap-1.5 font-semibold text-primary-600 dark:text-primary-400"><input type="checkbox" wire:model="dryRun" class="rounded" /> Dry-Run (nur prüfen)</label>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button type="button" wire:click="analyzeSource" class="px-3.5 py-2 text-xs font-medium rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
            Quelle analysieren
        </button>
        <button type="button" wire:click="startMigration" wire:confirm="Migrations-Job jetzt über rivocpd einreihen?" class="px-4 py-2 text-xs font-semibold rounded-lg bg-primary-600 text-white hover:bg-primary-500">
            {{ $dryRun ? 'Dry-Run starten' : 'Migration ausführen' }}
        </button>
    </div>

    @if($previewPlan)
        <div class="p-3 rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900 text-xs space-y-1.5">
            <div class="font-semibold">Analyse-Ergebnis (<code>{{ $previewPlan['format'] }}</code>):</div>
            <div class="font-mono text-[11px] text-gray-600 dark:text-gray-400">
                Web-Roots: {{ $previewPlan['items']['web_roots'] }} · SQL-Dumps: {{ $previewPlan['items']['sql_dumps'] }} · Maildirs: {{ $previewPlan['items']['maildirs'] }} · DNS-Zonen: {{ $previewPlan['items']['dns_zones'] }}
            </div>
            @foreach($previewPlan['notes'] as $note)
                <div class="text-gray-500">• {{ $note }}</div>
            @endforeach
        </div>
    @endif

    @if($jobs->isNotEmpty())
        <div class="space-y-1.5">
            <div class="text-xs font-semibold text-gray-700 dark:text-gray-300">Migrations-Verlauf</div>
            @foreach($jobs as $job)
                <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 text-xs">
                    <div>
                        <span class="font-mono">{{ $job->source_path }}</span>
                        <span class="text-gray-500 ml-1">({{ $job->source_format }}{{ $job->dry_run ? ', Dry-Run' : '' }})</span>
                    </div>
                    <span class="px-2 py-0.5 rounded font-mono text-[10px] bg-gray-100 dark:bg-gray-800">{{ $job->status }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
