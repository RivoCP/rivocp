<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5">
            <button
                type="button"
                wire:click="$set('selectedCategory', 'all')"
                class="px-2.5 py-1 rounded-md text-[11px] font-medium transition {{ $selectedCategory === 'all' ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}"
            >
                Alle ({{ count($catalog) }})
            </button>
            @foreach($categories as $cat)
                <button
                    type="button"
                    wire:click="$set('selectedCategory', '{{ $cat }}')"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium transition {{ $selectedCategory === $cat ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}"
                >
                    {{ $cat }}
                </button>
            @endforeach
        </div>
        <button
            type="button"
            wire:click="refreshCatalog"
            class="px-2.5 py-1 rounded-md text-[11px] font-medium border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition"
        >
            Katalog aus Registry aktualisieren
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach($filteredCatalog as $slug => $app)
            @php
                $sourceLabel = match($app['source_type'] ?? 'archive') {
                    'composer' => 'Composer',
                    'github_release' => 'GitHub Release',
                    default => 'Upstream-Archiv',
                };
            @endphp
            <button
                type="button"
                wire:click="$set('selectedApp', '{{ $slug }}')"
                class="text-left p-3 rounded-lg border transition {{ $selectedApp === $slug ? 'border-primary-500 bg-primary-50/70 dark:bg-primary-950/30' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 hover:border-gray-300 dark:hover:border-gray-700' }}"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-gray-900 dark:text-gray-100">{{ $app['name'] }}</span>
                    <span class="text-[10px] font-mono text-gray-500">{{ $app['version'] }}</span>
                </div>
                <div class="flex items-center justify-between gap-1 text-[10px] mt-0.5">
                    <span class="text-primary-600 dark:text-primary-400">{{ $app['category'] }} · PHP {{ $app['min_php'] }}+</span>
                    <span class="font-mono text-gray-400">{{ $sourceLabel }}</span>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5 line-clamp-2">{{ $app['summary'] }}</p>
            </button>
        @endforeach
    </div>

    <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-900/60 space-y-3">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Admin-E-Mail</label>
                <input type="email" wire:model="adminEmail" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3 py-1.5 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Seitentitel</label>
                <input type="text" wire:model="siteTitle" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3 py-1.5 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Zielpfad</label>
                <input type="text" wire:model="installPath" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3 py-1.5 font-mono text-xs" />
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] text-gray-500 dark:text-gray-400">
                Quelle: <code class="font-mono">{{ $catalog[$selectedApp]['source_type'] ?? 'archive' }}</code> ·
                VHost-Profil: <code class="font-mono">{{ $catalog[$selectedApp]['vhost_profile'] ?? 'default' }}</code> ·
                DB: <code class="font-mono">{{ ($catalog[$selectedApp]['needs_db'] ?? true) ? 'MariaDB automatisch' : 'Keine DB nötig' }}</code>
            </span>
            <button
                type="button"
                wire:click="installApp"
                wire:confirm="{{ $catalog[$selectedApp]['name'] ?? 'App' }} jetzt auf dieser Website installieren?"
                class="px-4 py-2 text-xs font-semibold rounded-lg bg-primary-600 text-white hover:bg-primary-500 transition"
            >
                {{ $catalog[$selectedApp]['name'] ?? 'App' }} jetzt installieren
            </button>
        </div>
    </div>

    @if($installations->isNotEmpty())
        <div class="space-y-1.5">
            <div class="text-xs font-semibold text-gray-700 dark:text-gray-300">Installationsverlauf</div>
            @foreach($installations as $inst)
                <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 text-xs">
                    <div>
                        <span class="font-semibold">{{ $inst->app_name }}</span>
                        <span class="font-mono text-[11px] text-gray-500 ml-1">{{ $inst->install_path }}</span>
                        @if($inst->database_name)
                            <span class="text-[11px] text-gray-500 ml-2">DB: <code>{{ $inst->database_name }}</code></span>
                        @endif
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono {{ $inst->status === 'installed' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' }}">
                        {{ $inst->status }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>
