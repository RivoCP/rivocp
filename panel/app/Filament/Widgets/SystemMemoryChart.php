<?php

namespace App\Filament\Widgets;

use App\Services\MonitorDataService;
use App\Support\RivoLang;
use Filament\Widgets\ChartWidget;

class SystemMemoryChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $pollingInterval = '30s';

    protected ?string $maxHeight = '260px';

    public function getHeading(): ?string
    {
        return RivoLang::label('Arbeitsspeicher-Auslastung (Live)', 'Memory Utilization (Live)');
    }

    public function getDescription(): ?string
    {
        $mem = app(MonitorDataService::class)->memorySummary();

        return RivoLang::label(
            "Gesamt-RAM: {$mem['total_gb']} GB · Aktiv belegt: {$mem['used_pct']}%",
            "Total RAM: {$mem['total_gb']} GB · Active Used: {$mem['used_pct']}%"
        );
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $mem = app(MonitorDataService::class)->memorySummary();
        $freeOnly = max(0.0, round($mem['available_gb'] - $mem['cached_gb'], 2));

        return [
            'datasets' => [
                [
                    'label' => 'GB',
                    'data' => [
                        $mem['used_gb'],
                        $mem['cached_gb'],
                        $freeOnly,
                    ],
                    'backgroundColor' => [
                        '#18181b', // Zinc 900 - Active Used
                        '#71717a', // Zinc 500 - Cached/Buffers
                        '#d4d4d8', // Zinc 300 - Free
                    ],
                    'borderWidth' => 0,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => [
                "Used ({$mem['used_gb']} GB)",
                "Cached ({$mem['cached_gb']} GB)",
                "Free ({$freeOnly} GB)",
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '66%',
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
