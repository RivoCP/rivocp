<?php

namespace App\Filament\Widgets;

use App\Services\MonitorDataService;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class ServerTelemetryWidget extends Widget
{
    protected string $view = 'filament.widgets.server-telemetry-widget';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()?->typ === 'admin';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'telemetry' => app(MonitorDataService::class)->liveTelemetry(),
        ];
    }

    public static function formatRate(float $kbps): string
    {
        if ($kbps >= 1024.0) {
            return number_format($kbps / 1024.0, 2) . ' MB/s';
        }

        return number_format($kbps, 1) . ' KB/s';
    }

    /**
     * Build SVG polyline coordinates for a compact 160x36 sparkline.
     *
     * @param  list<float>  $series
     * @return array{line: string, area: string}
     */
    public static function sparklinePaths(array $series, ?float $maxOverride = null): array
    {
        $w = 160.0;
        $h = 34.0;
        $padY = 3.0;

        if (count($series) < 2) {
            $val = (float) ($series[0] ?? 0.0);
            $series = [$val, $val];
        }

        $max = $maxOverride ?? max(1.0, (float) max($series));
        $count = count($series);
        $stepX = $w / max(1, $count - 1);

        $points = [];
        foreach ($series as $idx => $value) {
            $x = round($idx * $stepX, 1);
            $ratio = max(0.0, min(1.0, ((float) $value) / $max));
            $y = round(($h - $padY) - ($ratio * ($h - $padY * 2)), 1);
            $points[] = "{$x},{$y}";
        }

        $line = implode(' ', $points);
        $area = "0,{$h} {$line} {$w},{$h}";

        return ['line' => $line, 'area' => $area];
    }
}
