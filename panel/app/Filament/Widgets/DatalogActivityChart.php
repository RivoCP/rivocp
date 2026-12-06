<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class DatalogActivityChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Provisioning & Datalog Activity';

    protected ?string $description = 'Live server configuration changes (Inserts, Updates, Deletes)';

    protected ?string $pollingInterval = '30s';

    protected ?string $maxHeight = '260px';

    /**
     * Hidden from the main Dashboard to keep the overview focused on
     * hosting KPIs, live resource telemetry, security posture, and service health.
     */
    public static function canView(): bool
    {
        return false;
    }

    public ?string $filter = '24h';

    protected function getFilters(): ?array
    {
        return [
            '24h' => 'Last 24 Hours',
            '7d' => 'Last 7 Days',
            '30d' => 'Last 30 Days',
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $now = time();
        $labels = [];
        $inserts = [];
        $updates = [];
        $deletes = [];

        if ($this->filter === '24h') {
            $step = 3600 * 2; // 12 buckets of 2h
            $count = 12;
            $format = 'H:i';
        } elseif ($this->filter === '7d') {
            $step = 86400;
            $count = 7;
            $format = 'D d.m';
        } else {
            $step = 86400 * 3;
            $count = 10;
            $format = 'd.m';
        }

        for ($i = $count - 1; $i >= 0; $i--) {
            $start = $now - (($i + 1) * $step);
            $end = $now - ($i * $step);
            $labels[] = date($format, $end);

            $rows = DB::table('sys_datalog')
                ->select('action', DB::raw('COUNT(*) as total'))
                ->whereBetween('tstamp', [$start, $end])
                ->groupBy('action')
                ->pluck('total', 'action');

            $inserts[] = (int) ($rows['i'] ?? 0);
            $updates[] = (int) ($rows['u'] ?? 0);
            $deletes[] = (int) ($rows['d'] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Inserts',
                    'data' => $inserts,
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.14)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Updates',
                    'data' => $updates,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.10)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Deletes',
                    'data' => $deletes,
                    'borderColor' => '#ef4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.08)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
