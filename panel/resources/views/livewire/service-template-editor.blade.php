<div class="space-y-4">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
            @foreach(['all' => 'Alle', 'web' => 'Webserver', 'mail' => 'Mail & Rspamd', 'dns' => 'DNS'] as $key => $label)
                <x-filament::button
                    size="xs"
                    :color="$categoryFilter === $key ? 'primary' : 'gray'"
                    :outlined="$categoryFilter !== $key"
                    wire:click="$set('categoryFilter', '{{ $key }}')"
                >
                    {{ $label }}
                </x-filament::button>
            @endforeach
        </div>
        <div class="text-xs text-gray-500 dark:text-gray-400">
            Update-sicher gespeichert in <code class="font-mono">/usr/local/rivocp/server/conf-custom/</code>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:minmax(240px,320px) minmax(0,1fr);gap:16px;align-items:start;">
        {{-- Template list --}}
        <div style="max-height:560px;overflow-y:auto;padding-right:4px;" class="space-y-1.5">
            @foreach($templates as $name => $meta)
                @php $isSelected = $selectedTemplate === $name; $isOverridden = array_key_exists($name, $overrides); @endphp
                <button
                    type="button"
                    wire:click="selectTemplate('{{ $name }}')"
                    style="width:100%;text-align:left;padding:10px 12px;border-radius:10px;border:1px solid {{ $isSelected ? '#10b981' : 'rgba(148,163,184,0.22)' }};background:{{ $isSelected ? 'rgba(16,185,129,0.08)' : 'transparent' }};cursor:pointer;"
                >
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <span class="text-xs font-semibold text-gray-900 dark:text-gray-100 truncate">{{ $meta['label'] }}</span>
                        <x-filament::badge size="sm" :color="$isOverridden ? 'warning' : 'gray'">
                            {{ $isOverridden ? 'Override' : 'Standard' }}
                        </x-filament::badge>
                    </div>
                    <div style="font-size:11px;margin-top:2px;" class="font-mono text-gray-500 dark:text-gray-400 truncate">{{ $name }}</div>
                </button>
            @endforeach
        </div>

        {{-- Editor / Preview / Diff --}}
        <div class="space-y-3">
            <div style="padding:12px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);">
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                    <div>
                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $currentMeta['label'] }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $currentMeta['description'] }}</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;">
                        @foreach(['editor' => 'Editor', 'preview' => 'Live-Vorschau', 'diff' => 'Diff vs. Original'] as $mode => $modeLabel)
                            <x-filament::button
                                size="xs"
                                :color="$viewMode === $mode ? 'primary' : 'gray'"
                                :outlined="$viewMode !== $mode"
                                wire:click="setViewMode('{{ $mode }}')"
                            >
                                {{ $modeLabel }}
                            </x-filament::button>
                        @endforeach
                    </div>
                </div>

                @if(!empty($currentMeta['variables']))
                    <div style="margin-top:10px;padding-top:10px;border-top:1px solid rgba(148,163,184,0.18);">
                        <div style="font-size:11px;margin-bottom:6px;" class="font-medium text-gray-500 dark:text-gray-400">Verfügbare Variablen (Klick zum Einfügen):</div>
                        <div style="display:flex;flex-wrap:wrap;gap:4px;">
                            @foreach($currentMeta['variables'] as $varKey => $varDesc)
                                <button
                                    type="button"
                                    title="{{ $varDesc }}"
                                    wire:click="insertVariable('{{ $varKey }}')"
                                    style="padding:2px 8px;font-size:11px;border-radius:6px;border:1px solid rgba(148,163,184,0.3);background:transparent;cursor:pointer;"
                                    class="font-mono text-gray-700 dark:text-gray-200"
                                >
                                    {{ $varKey }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if(!empty($validationErrors))
                <div style="padding:12px;border-radius:10px;border:1px solid rgba(239,68,68,0.45);background:rgba(239,68,68,0.08);" class="text-xs text-red-700 dark:text-red-300 space-y-1">
                    <div class="font-semibold">Validierungsfehler:</div>
                    @foreach($validationErrors as $err)
                        <div>• {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @if($viewMode === 'editor')
                <textarea
                    wire:model.live.debounce.400ms="editorContent"
                    rows="18"
                    spellcheck="false"
                    style="width:100%;border-radius:10px;border:1px solid rgba(148,163,184,0.3);padding:12px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;line-height:1.5;background:transparent;"
                    class="text-gray-900 dark:text-gray-100"
                ></textarea>
            @elseif($viewMode === 'preview')
                <div style="display:flex;align-items:center;gap:8px;">
                    <label class="text-xs text-gray-600 dark:text-gray-400">Beispiel-Domain:</label>
                    <div style="width:240px;">
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model.live.debounce.300ms="sampleDomain" />
                        </x-filament::input.wrapper>
                    </div>
                </div>
                <pre style="width:100%;max-height:420px;overflow:auto;border-radius:10px;border:1px solid #1e293b;background:#0b101b;color:#6ee7b7;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;padding:12px;white-space:pre-wrap;">{{ $previewOutput }}</pre>
            @else
                <div style="width:100%;max-height:420px;overflow:auto;border-radius:10px;border:1px solid #1e293b;background:#0b101b;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;padding:12px;" class="space-y-0.5">
                    @foreach($diffLines as $dl)
                        @if($dl['type'] === 'added')
                            <div style="background:rgba(16,185,129,0.18);color:#6ee7b7;padding:0 6px;">+ {{ $dl['line'] }}</div>
                        @elseif($dl['type'] === 'removed')
                            <div style="background:rgba(239,68,68,0.18);color:#fca5a5;padding:0 6px;">- {{ $dl['line'] }}</div>
                        @else
                            <div style="color:#94a3b8;padding:0 6px;">&nbsp; {{ $dl['line'] }}</div>
                        @endif
                    @endforeach
                </div>
            @endif

            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding-top:4px;">
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                    <x-filament::button size="sm" color="primary" wire:click="saveOverride">
                        Override speichern &amp; auf Server anwenden
                    </x-filament::button>
                    @if($hasOverride)
                        <x-filament::button
                            size="sm"
                            color="danger"
                            outlined
                            wire:click="resetToDefault"
                            wire:confirm="Override löschen und auf das RivoCP-Standard-Template zurücksetzen?"
                        >
                            Auf Standard zurücksetzen
                        </x-filament::button>
                    @endif
                </div>
                <span style="font-size:11px;" class="text-gray-500 dark:text-gray-400">
                    Auto-Rollback aktiv bei Syntaxfehler im Dienst-Check
                </span>
            </div>
        </div>
    </div>
</div>
