<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\BeszelMonitoringPage;
use App\Services\BeszelApiClient;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Displays live Beszel Hub telemetry directly on the RivoCP Dashboard for administrators
 * when Beszel is enabled & reachable; automatically hides otherwise so the standard
 * rivocpd / monitor_data widgets remain the seamless fallback.
 */
class BeszelLiveStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $pollingInterval = '30s';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        if (Auth::user()?->typ !== 'admin') {
            return false;
        }

        return app(BeszelApiClient::class)->fetchSummary()['available'] === true;
    }

    protected function getColumns(): int|array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'lg' => 4,
        ];
    }

    protected function getStats(): array
    {
        $data = app(BeszelApiClient::class)->fetchSummary();
        if (! $data['available']) {
            return [];
        }

        $beszelUrl = BeszelMonitoringPage::getUrl();
        $allUp = $data['nodes_online'] === $data['nodes_total'] && $data['nodes_total'] > 0;

        return [
            Stat::make('Beszel Nodes', $data['nodes_online'] . ' / ' . $data['nodes_total'] . ' online')
                ->description('Live Cluster-Status · Klick für Details')
                ->descriptionIcon(Heroicon::OutlinedServerStack)
                ->color($allUp ? 'success' : 'warning')
                ->url($beszelUrl),

            Stat::make('Beszel CPU (Ø)', $data['cpu_pct'] . ' %')
                ->description('Echtzeit-Auslastung über aktive Nodes')
                ->descriptionIcon(Heroicon::OutlinedCpuChip)
                ->color($data['cpu_pct'] >= 85 ? 'danger' : ($data['cpu_pct'] >= 65 ? 'warning' : 'success'))
                ->url($beszelUrl),

            Stat::make('Beszel RAM (Ø)', $data['mem_pct'] . ' %')
                ->description('Arbeitsspeicher-Belegung')
                ->descriptionIcon(Heroicon::OutlinedCircleStack)
                ->color($data['mem_pct'] >= 90 ? 'danger' : ($data['mem_pct'] >= 75 ? 'warning' : 'info'))
                ->url($beszelUrl),

            Stat::make('Beszel Disk · Net', $data['disk_pct'] . ' % · ' . $data['net_mb_s'] . ' MB/s')
                ->description('Speicherplatz & aktueller Netzwerk-Durchsatz')
                ->descriptionIcon(Heroicon::OutlinedArrowTrendingUp)
                ->color($data['disk_pct'] >= 85 ? 'danger' : 'primary')
                ->url($beszelUrl),
        ];
    }
}
