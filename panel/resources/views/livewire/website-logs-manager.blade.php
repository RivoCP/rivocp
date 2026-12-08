<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <x-filament::button
                type="button"
                size="sm"
                :color="$logType === 'error' ? 'primary' : 'gray'"
                wire:click="setLogType('error')"
                icon="heroicon-o-exclamation-triangle"
            >
                Error Log
            </x-filament::button>
            <x-filament::button
                type="button"
                size="sm"
                :color="$logType === 'access' ? 'primary' : 'gray'"
                wire:click="setLogType('access')"
                icon="heroicon-o-document-text"
            >
                Access Log
            </x-filament::button>
            <x-filament::button
                type="button"
                size="sm"
                color="gray"
                wire:click="$refresh"
                icon="heroicon-o-arrow-path"
            >
                Aktualisieren
            </x-filament::button>
        </div>

        <div style="min-width: 14rem;">
            <x-filament::input.wrapper>
                <x-filament::input
                    type="text"
                    wire:model.live.debounce.300ms="filter"
                    placeholder="Log-Zeilen filtern…"
                />
            </x-filament::input.wrapper>
        </div>
    </div>

    <div style="border-radius: 0.625rem; border: 1px solid rgba(148,163,184,0.25); background: #0f172a; color: #e2e8f0; padding: 0.875rem 1rem; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.74rem; line-height: 1.5; max-height: 28rem; overflow: auto;">
        @if ($logPath === null)
            <div style="color: #94a3b8;">
                Noch keine {{ $logType === 'access' ? 'Access' : 'Error' }}-Logdatei für <strong>{{ $record->domain }}</strong> gefunden.
            </div>
        @elseif (empty($entries))
            <div style="color: #94a3b8;">
                Keine passenden Einträge in <code>{{ $logPath }}</code>.
            </div>
        @else
            <div style="color: #64748b; margin-bottom: 0.5rem; font-size: 0.68rem;">
                Quelle: {{ $logPath }} (letzte {{ count($entries) }} Zeilen)
            </div>
            @foreach ($entries as $line)
                <div style="white-space: pre-wrap; word-break: break-all; padding: 1px 0;">{{ $line }}</div>
            @endforeach
        @endif
    </div>
</div>
