<?php

namespace App\Filament\Widgets;

use App\Models\Server;
use App\Services\MonitorDataService;
use Filament\Widgets\Widget;

class ServerServicesWidget extends Widget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.server-services-widget';

    protected ?string $pollingInterval = '30s';

    protected function getViewData(): array
    {
        $monitor = app(MonitorDataService::class);
        $os = $monitor->latest('os_info')['data'];
        $load = $monitor->latest('server_load')['data'];
        $services = $monitor->servicesStatus();
        $server = Server::query()->where('active', 1)->first();

        $upDays = (int) ($load['up_days'] ?? 0);
        $upHours = (int) ($load['up_hours'] ?? 0);
        $upMins = (int) ($load['up_minutes'] ?? 0);

        return [
            'hostname' => $server?->server_name ?? 'localhost',
            'osName' => trim(($os['name'] ?? 'Linux') . ' ' . ($os['version'] ?? '')),
            'uptime' => "{$upDays}d {$upHours}h {$upMins}m",
            'load1' => number_format((float) ($load['load_1'] ?? 0), 2),
            'load5' => number_format((float) ($load['load_5'] ?? 0), 2),
            'load15' => number_format((float) ($load['load_15'] ?? 0), 2),
            'services' => $services,
            'onlineCount' => count(array_filter($services)),
            'totalCount' => count($services),
        ];
    }
}
