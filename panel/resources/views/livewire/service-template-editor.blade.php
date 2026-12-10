<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['all' => 'Alle', 'web' => 'Webserver', 'mail' => 'Mail & Rspamd', 'dns' => 'DNS'] as $key => $label)
                <button
                    type="button"
                    wire:click="$set('categoryFilter', '{{ $key }}')"
                    class="px-3 py-1.5 text-xs font-medium rounded-lg border transition {{ $categoryFilter === $key ? 'bg-primary-600 text-white border-primary-600' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <div class="text-xs text-gray-500 dark:text-gray-400">
            Update-sicher gespeichert in <code class="font-mono">/usr/local/rivocp/server/conf-custom/</code>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Template list --}}
        <div class="lg:col-span-4 space-y-1.5 max-h-[560px] overflow-y-auto pr-1">
            @foreach($templates as $name => $meta)
                @php $isSelected = $selectedTemplate === $name; $isOverridden = array_key_exists($name, $overrides); @endphp
                <button
                    type="button"
                    wire:click="selectTemplate('{{ $name }}')"
                    class="w-full text-left p-2.5 rounded-lg border transition {{ $isSelected ? 'border-primary-500 bg-primary-50/70 dark:bg-primary-950/30' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 hover:border-gray-300 dark:hover:border-gray-700' }}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-900 dark:text-gray-100 truncate">{{ $meta['label'] }}</span>
                        @if($isOverridden)
                            <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Override</span>
                        @else
                            <span class="px-1.5 py-0.5 text-[10px] font-medium rounded bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">Standard</span>
                        @endif
                    </div>
                    <div class="text-[11px] font-mono text-gray-500 dark:text-gray-400 truncate mt-0.5">{{ $name }}</div>
                </button>
            @endforeach
        </div>

        {{-- Editor / Preview / Diff --}}
        <div class="lg:col-span-8 space-y-3">
            <div class="p-3 rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-900/60">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $currentMeta['label'] }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $currentMeta['description'] }}</div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @foreach(['editor' => 'Editor', 'preview' => 'Live-Vorschau', 'diff' => 'Diff vs. Original'] as $mode => $modeLabel)
                            <button
                                type="button"
                                wire:click="setViewMode('{{ $mode }}')"
                                class="px-2.5 py-1 text-xs font-medium rounded-md border transition {{ $viewMode === $mode ? 'bg-primary-600 text-white border-primary-600' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700' }}"
                            >
                                {{ $modeLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if(!empty($currentMeta['variables']))
                    <div class="mt-2.5 pt-2.5 border-t border-gray-200 dark:border-gray-800">
                        <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400 mb-1.5">Verfügbare Variablen (Klick zum Einfügen):</div>
                        <div class="flex flex-wrap gap-1">
                            @foreach($currentMeta['variables'] as $varKey => $varDesc)
                                <button
                                    type="button"
                                    title="{{ $varDesc }}"
                                    wire:click="insertVariable('{{ $varKey }}')"
                                    class="px-2 py-0.5 text-[11px] font-mono rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:border-primary-500"
                                >
                                    {{ $varKey }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if(!empty($validationErrors))
                <div class="p-3 rounded-lg border border-red-300 bg-red-50 dark:bg-red-950/30 dark:border-red-800 text-xs text-red-700 dark:text-red-300 space-y-1">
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
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 text-gray-900 dark:text-gray-100 font-mono text-xs p-3 focus:border-primary-500 focus:ring-primary-500"
                ></textarea>
            @elseif($viewMode === 'preview')
                <div class="flex items-center gap-2">
                    <label class="text-xs text-gray-600 dark:text-gray-400">Beispiel-Domain:</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="sampleDomain"
                        class="px-2.5 py-1 text-xs font-mono rounded-md border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 text-gray-900 dark:text-gray-100"
                    />
                </div>
                <pre class="w-full max-h-[420px] overflow-auto rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-950 text-emerald-300 font-mono text-xs p-3 whitespace-pre-wrap">{{ $previewOutput }}</pre>
            @else
                <div class="w-full max-h-[420px] overflow-auto rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-950 font-mono text-xs p-3 space-y-0.5">
                    @foreach($diffLines as $dl)
                        @if($dl['type'] === 'added')
                            <div class="bg-emerald-950/70 text-emerald-300 px-1.5">+ {{ $dl['line'] }}</div>
                        @elseif($dl['type'] === 'removed')
                            <div class="bg-red-950/70 text-red-300 px-1.5">- {{ $dl['line'] }}</div>
                        @else
                            <div class="text-gray-400 px-1.5">&nbsp; {{ $dl['line'] }}</div>
                        @endif
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        wire:click="saveOverride"
                        class="px-4 py-2 text-xs font-semibold rounded-lg bg-primary-600 text-white hover:bg-primary-500 transition"
                    >
                        Override speichern &amp; auf Server anwenden
                    </button>
                    @if($hasOverride)
                        <button
                            type="button"
                            wire:click="resetToDefault"
                            wire:confirm="Override löschen und auf das RivoCP-Standard-Template zurücksetzen?"
                            class="px-3 py-2 text-xs font-medium rounded-lg border border-red-300 dark:border-red-800 text-red-700 dark:text-red-300 hover:bg-red-50 dark:hover:bg-red-950/30 transition"
                        >
                            Auf Standard zurücksetzen
                        </button>
                    @endif
                </div>
                <span class="text-[11px] text-gray-500 dark:text-gray-400">
                    Auto-Rollback aktiv bei Syntaxfehler im Dienst-Check
                </span>
            </div>
        </div>
    </div>
</div>
