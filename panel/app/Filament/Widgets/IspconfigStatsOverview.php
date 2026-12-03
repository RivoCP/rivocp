<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use App\Models\DnsZone;
use App\Models\MailDomain;
use App\Models\Server;
use App\Models\WebDomain;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class IspconfigStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $maxUpdated = (int) (Server::query()->max('updated') ?? 0);
        $pendingJobs = (int) DB::table('sys_datalog')
            ->where('datalog_id', '>', $maxUpdated)
            ->count();

        return [
            Stat::make('Websites', WebDomain::query()->where('type', 'vhost')->count())
                ->description('Active virtual hosts')
                ->color('primary'),
            Stat::make('Clients', Client::query()->count())
                ->description('Customers & resellers')
                ->color('info'),
            Stat::make('Mail Domains', MailDomain::query()->where('active', 'y')->count())
                ->description('Active mail domains')
                ->color('success'),
            Stat::make('DNS Zones', DnsZone::query()->where('active', 'Y')->count())
                ->description('Active SOA zones')
                ->color('warning'),
            Stat::make('Pending Jobs', $pendingJobs)
                ->description('Queued sys_datalog items')
                ->color($pendingJobs > 0 ? 'warning' : 'success'),
            Stat::make('Servers', Server::query()->where('active', 1)->count())
                ->description('Active managed nodes')
                ->color('gray'),
        ];
    }
}
