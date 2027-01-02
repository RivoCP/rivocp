<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ \App\Support\RivoLang::label('Live-Dienste & Server-Status', 'Live Services & Node Health') }}
        </x-slot>

        <x-slot name="description">
            {{ $hostname }} · {{ $osName }} · {{ \App\Support\RivoLang::label('Laufzeit', 'Uptime') }} {{ $uptime }}
        </x-slot>

        <x-slot name="headerEnd">
            <x-filament::badge :color="$onlineCount === $totalCount ? 'success' : 'warning'">
                {{ $onlineCount }} / {{ $totalCount }} Online
            </x-filament::badge>
        </x-slot>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.625rem;">
            @foreach($services as $name => $isOnline)
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.25);">
                    <span style="font-size: 0.875rem; font-weight: 500;">{{ $name }}</span>
                    <x-filament::badge :color="$isOnline ? 'success' : 'danger'">
                        {{ $isOnline ? 'Online' : 'Offline' }}
                    </x-filament::badge>
                </div>
            @endforeach
        </div>

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid rgba(148, 163, 184, 0.2); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; font-size: 0.75rem; opacity: 0.8;">
            <span>{{ \App\Support\RivoLang::label('Systemlast (1m / 5m / 15m)', 'Load Avg (1m / 5m / 15m)') }}: <strong>{{ $load1 }} / {{ $load5 }} / {{ $load15 }}</strong></span>
            <span>{{ \App\Support\RivoLang::label('Auto-Aktualisierung: 30s', 'Auto-refresh: 30s') }}</span>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
