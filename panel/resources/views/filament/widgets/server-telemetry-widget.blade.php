@php
    use App\Filament\Widgets\ServerTelemetryWidget;
    use App\Support\RivoLang;

    $cpu = $telemetry['cpu'];
    $mem = $telemetry['memory'];
    $net = $telemetry['network'];
    $disk = $telemetry['disk'];

    $cpuSpark = ServerTelemetryWidget::sparklinePaths($cpu['history'], 100.0);
    $ramSpark = ServerTelemetryWidget::sparklinePaths($mem['history'], 100.0);
    $netMax = max(10.0, (float) max(array_merge([0.0], $net['rx_history'], $net['tx_history'])));
    $rxSpark = ServerTelemetryWidget::sparklinePaths($net['rx_history'], $netMax);
    $txSpark = ServerTelemetryWidget::sparklinePaths($net['tx_history'], $netMax);

    $cpuBarColor = $cpu['percent'] >= 85 ? 'bg-red-500' : ($cpu['percent'] >= 65 ? 'bg-amber-500' : 'bg-zinc-900 dark:bg-zinc-100');
    $ramBarColor = $mem['used_pct'] >= 90 ? 'bg-red-500' : ($mem['used_pct'] >= 75 ? 'bg-amber-500' : 'bg-zinc-900 dark:bg-zinc-100');
    $diskBarColor = $disk['used_pct'] >= 85 ? 'bg-red-500' : ($disk['used_pct'] >= 70 ? 'bg-amber-500' : 'bg-zinc-900 dark:bg-zinc-100');
@endphp

<x-filament-widgets::widget>
    <div wire:poll.5s class="space-y-3">
        {{-- Compact Telemetry Header --}}
        <div class="flex flex-wrap items-center justify-between gap-2 px-0.5">
            <div class="flex items-center gap-2">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                </span>
                <h3 class="text-sm font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                    {{ RivoLang::label('Live Server-Telemetrie', 'Live Server Telemetry') }}
                </h3>
                <span class="rounded-md border border-zinc-200 bg-zinc-100 px-2 py-0.5 font-mono text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">
                    {{ $telemetry['hostname'] }}
                </span>
            </div>

            <div class="flex items-center gap-3 text-xs text-zinc-500 dark:text-zinc-400">
                <span>{{ RivoLang::label('Laufzeit', 'Uptime') }}: <strong class="font-medium text-zinc-800 dark:text-zinc-200">{{ $telemetry['uptime'] }}</strong></span>
                <span class="font-mono">{{ $telemetry['updated_at'] }}</span>
            </div>
        </div>

        {{-- 4-Column TweakCN / Shadcn Telemetry Grid --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- 1. CPU --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        CPU
                    </span>
                    <span class="rounded-md bg-zinc-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
                        {{ $cpu['cores'] }} {{ $cpu['cores'] === 1 ? RivoLang::label('Kern', 'Core') : RivoLang::label('Kerne', 'Cores') }}
                    </span>
                </div>

                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ number_format($cpu['percent'], 1) }}%
                    </span>
                    <span class="font-mono text-xs text-zinc-500 dark:text-zinc-400">
                        {{ RivoLang::label('Last', 'Load') }} {{ $cpu['load_1'] }} · {{ $cpu['load_5'] }} · {{ $cpu['load_15'] }}
                    </span>
                </div>

                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                    <div class="h-full rounded-full transition-all duration-300 {{ $cpuBarColor }}" style="width: {{ max(2, min(100, $cpu['percent'])) }}%"></div>
                </div>

                <div class="mt-3">
                    <svg viewBox="0 0 160 34" class="h-9 w-full overflow-visible" preserveAspectRatio="none">
                        <polygon points="{{ $cpuSpark['area'] }}" class="fill-zinc-900/10 dark:fill-zinc-100/10" />
                        <polyline points="{{ $cpuSpark['line'] }}" fill="none" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="stroke-zinc-900 dark:stroke-zinc-100" />
                    </svg>
                </div>
            </div>

            {{-- 2. RAM --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        {{ RivoLang::label('Arbeitsspeicher (RAM)', 'Memory (RAM)') }}
                    </span>
                    <span class="rounded-md bg-zinc-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
                        {{ $mem['total_gb'] }} GB
                    </span>
                </div>

                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ number_format($mem['used_pct'], 1) }}%
                    </span>
                    <span class="font-mono text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $mem['used_gb'] }} / {{ $mem['total_gb'] }} GB
                    </span>
                </div>

                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                    <div class="h-full rounded-full transition-all duration-300 {{ $ramBarColor }}" style="width: {{ max(2, min(100, $mem['used_pct'])) }}%"></div>
                </div>

                <div class="mt-3 flex items-end justify-between gap-2">
                    <svg viewBox="0 0 160 34" class="h-9 w-full overflow-visible" preserveAspectRatio="none">
                        <polygon points="{{ $ramSpark['area'] }}" class="fill-sky-500/12" />
                        <polyline points="{{ $ramSpark['line'] }}" fill="none" stroke="#0ea5e9" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
            </div>

            {{-- 3. Network (RX / TX) --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        {{ RivoLang::label('Netzwerk', 'Network') }}
                    </span>
                    <span class="rounded-md bg-zinc-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
                        {{ $net['interface'] }}
                    </span>
                </div>

                <div class="mt-2 grid grid-cols-2 gap-2">
                    <div>
                        <p class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">↓ RX (In)</p>
                        <p class="font-mono text-base font-semibold text-zinc-950 dark:text-white">
                            {{ ServerTelemetryWidget::formatRate($net['rx_kbps']) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-sky-600 dark:text-sky-400">↑ TX (Out)</p>
                        <p class="font-mono text-base font-semibold text-zinc-950 dark:text-white">
                            {{ ServerTelemetryWidget::formatRate($net['tx_kbps']) }}
                        </p>
                    </div>
                </div>

                <p class="mt-1.5 font-mono text-[11px] text-zinc-500 dark:text-zinc-400">
                    {{ RivoLang::label('Gesamt', 'Total') }}: ↓ {{ $net['rx_total_gb'] }} GB · ↑ {{ $net['tx_total_gb'] }} GB
                </p>

                <div class="mt-2">
                    <svg viewBox="0 0 160 34" class="h-9 w-full overflow-visible" preserveAspectRatio="none">
                        <polygon points="{{ $rxSpark['area'] }}" class="fill-emerald-500/12" />
                        <polyline points="{{ $rxSpark['line'] }}" fill="none" stroke="#10b981" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
                        <polyline points="{{ $txSpark['line'] }}" fill="none" stroke="#0ea5e9" stroke-width="1.5" stroke-dasharray="3 2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
            </div>

            {{-- 4. Storage (/) --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        {{ RivoLang::label('Speicher (/)', 'Storage (/)') }}
                    </span>
                    <span class="rounded-md bg-zinc-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
                        {{ $disk['total_gb'] }} GB
                    </span>
                </div>

                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ number_format($disk['used_pct'], 1) }}%
                    </span>
                    <span class="font-mono text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $disk['used_gb'] }} / {{ $disk['total_gb'] }} GB
                    </span>
                </div>

                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                    <div class="h-full rounded-full transition-all duration-300 {{ $diskBarColor }}" style="width: {{ max(2, min(100, $disk['used_pct'])) }}%"></div>
                </div>

                <div class="mt-4 flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                    <span>{{ RivoLang::label('Frei', 'Free') }}: <strong class="font-mono text-zinc-800 dark:text-zinc-200">{{ $disk['free_gb'] }} GB</strong></span>
                    <span>Cache: <strong class="font-mono text-zinc-800 dark:text-zinc-200">{{ $mem['cached_gb'] }} GB</strong></span>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
