<div class="space-y-4">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
            <x-filament::button
                size="xs"
                :color="$selectedCategory === 'all' ? 'primary' : 'gray'"
                :outlined="$selectedCategory !== 'all'"
                wire:click="$set('selectedCategory', 'all')"
            >
                Alle ({{ count($catalog) }})
            </x-filament::button>
            @foreach($categories as $cat)
                <x-filament::button
                    size="xs"
                    :color="$selectedCategory === $cat ? 'primary' : 'gray'"
                    :outlined="$selectedCategory !== $cat"
                    wire:click="$set('selectedCategory', '{{ $cat }}')"
                >
                    {{ $cat }}
                </x-filament::button>
            @endforeach
        </div>
        <x-filament::button size="xs" color="gray" outlined icon="heroicon-m-arrow-path" wire:click="refreshCatalog">
            Katalog aktualisieren
        </x-filament::button>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;">
        @foreach($filteredCatalog as $slug => $app)
            @php
                $sourceLabel = match($app['source_type'] ?? 'archive') {
                    'composer' => 'Composer',
                    'github_release' => 'GitHub Release',
                    default => 'Upstream-Archiv',
                };
                $active = $selectedApp === $slug;
            @endphp
            <button
                type="button"
                wire:click="$set('selectedApp', '{{ $slug }}')"
                style="text-align:left;padding:12px;border-radius:10px;border:1px solid {{ $active ? '#10b981' : 'rgba(148,163,184,0.25)' }};background:{{ $active ? 'rgba(16,185,129,0.08)' : 'transparent' }};transition:border-color 0.15s;cursor:pointer;"
            >
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                    <span class="text-xs font-semibold text-gray-900 dark:text-white">{{ $app['name'] }}</span>
                    <x-filament::badge size="sm" :color="$active ? 'success' : 'gray'">{{ $app['version'] }}</x-filament::badge>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:11px;margin-top:4px;">
                    <span class="text-primary-600 dark:text-primary-400">{{ $app['category'] }} · PHP {{ $app['min_php'] }}+</span>
                    <span class="font-mono text-gray-400">{{ $sourceLabel }}</span>
                </div>
                <p style="font-size:11px;margin-top:6px;line-height:1.4;" class="text-gray-500 dark:text-gray-400">{{ $app['summary'] }}</p>
            </button>
        @endforeach
    </div>

    <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:14px;" class="space-y-3">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
            <div>
                <label class="block text-xs font-medium mb-1">Admin-E-Mail</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="email" wire:model="adminEmail" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Seitentitel</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="siteTitle" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Zielpfad</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="installPath" />
                </x-filament::input.wrapper>
            </div>
        </div>
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
            <span style="font-size:11px;" class="text-gray-500 dark:text-gray-400">
                Quelle: <code class="font-mono">{{ $catalog[$selectedApp]['source_type'] ?? 'archive' }}</code> ·
                VHost-Profil: <code class="font-mono">{{ $catalog[$selectedApp]['vhost_profile'] ?? 'default' }}</code> ·
                DB: <code class="font-mono">{{ ($catalog[$selectedApp]['needs_db'] ?? true) ? 'MariaDB automatisch' : 'Keine DB nötig' }}</code>
            </span>
            <x-filament::button
                size="sm"
                color="primary"
                icon="heroicon-m-rocket-launch"
                wire:click="installApp"
                wire:confirm="{{ $catalog[$selectedApp]['name'] ?? 'App' }} jetzt auf dieser Website installieren?"
            >
                {{ $catalog[$selectedApp]['name'] ?? 'App' }} jetzt installieren
            </x-filament::button>
        </div>
    </div>

    @if($installations->isNotEmpty())
        <div style="border-top:1px solid rgba(148,163,184,0.2);padding-top:12px;" class="space-y-2">
            <div class="text-xs font-semibold text-gray-700 dark:text-gray-300">Installationsverlauf</div>
            @foreach($installations as $inst)
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.2);" class="text-xs">
                    <div>
                        <span class="font-semibold">{{ $inst->app_name }}</span>
                        <span class="font-mono text-gray-500 ml-1" style="font-size:11px;">{{ $inst->install_path }}</span>
                        @if($inst->database_name)
                            <span class="text-gray-500 ml-2" style="font-size:11px;">DB: <code>{{ $inst->database_name }}</code></span>
                        @endif
                    </div>
                    <x-filament::badge size="sm" :color="$inst->status === 'installed' ? 'success' : ($inst->status === 'failed' ? 'danger' : 'warning')">
                        {{ $inst->status }}
                    </x-filament::badge>
                </div>
            @endforeach
        </div>
    @endif
</div>
