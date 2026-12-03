<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Live Services & Node Health
        </x-slot>

        <x-slot name="description">
            {{ $hostname }} · {{ $osName }} · Uptime {{ $uptime }}
        </x-slot>

        <x-slot name="headerEnd">
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $onlineCount === $totalCount ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400' }}">
                <span class="h-2 w-2 rounded-full {{ $onlineCount === $totalCount ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                {{ $onlineCount }} / {{ $totalCount }} Online
            </span>
        </x-slot>

        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            @foreach($services as $name => $isOnline)
                <div class="flex items-center justify-between rounded-lg border border-gray-200/80 dark:border-white/10 px-3 py-2">
                    <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $name }}</span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $isOnline ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        <span class="h-2 w-2 rounded-full {{ $isOnline ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        {{ $isOnline ? 'Online' : 'Offline' }}
                    </span>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-200/70 dark:border-white/10 pt-3 text-xs text-gray-500 dark:text-gray-400">
            <span>Load Avg (1m / 5m / 15m): <strong class="text-gray-700 dark:text-gray-200">{{ $load1 }} / {{ $load5 }} / {{ $load15 }}</strong></span>
            <span>Auto-refresh: 30s</span>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
