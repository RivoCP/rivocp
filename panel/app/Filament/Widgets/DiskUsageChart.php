<?php

namespace App\Filament\Widgets;

use App\Services\MonitorDataService;
use App\Support\RivoLang;
use Filament\Widgets\ChartWidget;

class DiskUsageChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $pollingInterval = '60s';

    protected ?string $maxHeight = '240px';

    public function getHeading(): ?string
    {
        return RivoLang::label('Speicher & Dateisysteme (%)', 'Storage & Mount Usage (%)');
    }

    public function getDescription(): ?string
    {
        return RivoLang::label('Live-Auslastung der eingehängten Dateisysteme', 'Live filesystem utilization from server monitor');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $disks = app(MonitorDataService::class)->diskSummary();

        $labels = [];
        $values = [];
        $colors = [];

        foreach ($disks as $disk) {
            $mount = (string) ($disk['mount'] ?? '');
            if (preg_match('#^(/run/credentials|/run/lock|/dev/shm|/sys|/proc|/snap)#', $mount)) {
                continue;
            }
            $labels[] = "{$mount} ({$disk['used']} / {$disk['size']})";
            $pct = $disk['percent'];
            $values[] = $pct;

            if ($pct >= 85) {
                $colors[] = '#ef4444';
            } elseif ($pct >= 70) {
                $colors[] = '#f59e0b';
            } else {
                $colors[] = '#18181b';
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Used %',
                    'data' => $values,
                    'backgroundColor' => $colors,
                    'borderRadius' => 6,
                    'barThickness' => 18,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'scales' => [
                'x' => [
                    'min' => 0,
                    'max' => 100,
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
        ];
    }
}
