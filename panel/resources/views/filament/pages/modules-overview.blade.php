<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                OpenAPI 3.1 Control Plane
            </x-slot>
            <x-slot name="description">
                Every RivoCP service module exposes standardized REST endpoints under <code>/api/v1/&lt;module&gt;</code> and can target dedicated multi-server nodes.
            </x-slot>

            <div class="flex flex-wrap gap-3">
                <a href="/docs/api" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-500">
                    Open Interactive OpenAPI Docs (/docs/api)
                </a>
                <a href="/docs/api.json" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 dark:border-white/15 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5">
                    Download OpenAPI 3.1 JSON (/docs/api.json)
                </a>
            </div>
        </x-filament::section>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach($modules as $m)
                <x-filament::section>
                    <x-slot name="heading">
                        {{ $m['name'] }} <span class="text-xs font-normal text-gray-400">v{{ $m['version'] }}</span>
                    </x-slot>
                    <x-slot name="headerEnd">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $m['enabled'] ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-gray-500/10 text-gray-500' }}">
                            {{ $m['enabled'] ? 'Active' : 'Disabled' }}
                        </span>
                    </x-slot>

                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">{{ $m['description'] }}</p>

                    <div class="space-y-1.5 text-xs text-gray-500 dark:text-gray-400">
                        <div><strong>Server Roles:</strong> <code>{{ implode(', ', $m['capabilities']) }}</code></div>
                        <div><strong>OpenAPI Base:</strong> <code>{{ $m['apiBase'] }}</code></div>
                        <div>
                            <strong>Assigned Cluster Nodes:</strong>
                            @if(count($m['nodes']) > 0)
                                {{ implode(', ', $m['nodes']) }}
                            @else
                                <span class="text-amber-600 dark:text-amber-400">No active node with this role</span>
                            @endif
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
