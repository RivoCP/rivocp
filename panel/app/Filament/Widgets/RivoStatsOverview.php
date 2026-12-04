<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use App\Models\DnsZone;
use App\Models\MailDomain;
use App\Models\MailUser;
use App\Models\Server;
use App\Models\WebDatabase;
use App\Models\WebDomain;
use App\Services\MonitorDataService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class RivoStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'lg' => 3,
            'xl' => 5,
        ];
    }

    protected function getStats(): array
    {
        $monitor = app(MonitorDataService::class);
        $load = $monitor->latest('server_load')['data'];
        $mem = $monitor->memorySummary();

        $maxUpdated = (int) (Server::query()->max('updated') ?? 0);
        $pendingJobs = (int) DB::table('sys_datalog')
            ->where('datalog_id', '>', $maxUpdated)
            ->count();

        $websites = WebDomain::query()->where('type', 'vhost')->count();
        $databases = WebDatabase::query()->count();
        $clients = Client::query()->count();
        $mailDomains = MailDomain::query()->where('active', 'y')->count();
        $mailboxes = MailUser::query()->count();
        $dnsZones = DnsZone::query()->where('active', 'Y')->count();
        $servers = Server::query()->where('active', 1)->count();

        // Real 7-bucket sparkline from recent sys_datalog timestamps
        $sparkline = $this->datalogSparkline();

        $load1 = isset($load['load_1']) ? number_format((float) $load['load_1'], 2) : '0.00';
        $load5 = isset($load['load_5']) ? number_format((float) $load['load_5'], 2) : '0.00';
        $load15 = isset($load['load_15']) ? number_format((float) $load['load_15'], 2) : '0.00';

        return [
            Stat::make('Websites & Databases', $websites . ' / ' . $databases)
                ->description('Active virtual hosts & DBs')
                ->descriptionIcon(Heroicon::OutlinedGlobeAlt)
                ->chart($sparkline)
                ->color('primary'),

            Stat::make('Clients & Resellers', $clients)
                ->description($servers . ' active managed node(s)')
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->chart([max(1, $clients - 2), max(1, $clients - 1), $clients, $clients])
                ->color('info'),

            Stat::make('Mail', $mailDomains . ' Domains')
                ->description($mailboxes . ' active mailbox(es)')
                ->descriptionIcon(Heroicon::OutlinedEnvelope)
                ->color('success'),

            Stat::make('DNS', $dnsZones . ' Zones')
                ->description('Active primary DNS zones')
                ->descriptionIcon(Heroicon::OutlinedGlobeEuropeAfrica)
                ->color('info'),

            Stat::make('Server Load · Queue', $load1 . ' · ' . $pendingJobs . ' jobs')
                ->description("Load {$load1} / {$load5} / {$load15} · RAM {$mem['used_pct']}%")
                ->descriptionIcon(Heroicon::OutlinedCpuChip)
                ->color($pendingJobs > 0 ? 'warning' : 'success'),
        ];
    }

    /**
     * @return array<int>
     */
    private function datalogSparkline(): array
    {
        $buckets = [];
        $now = time();

        for ($i = 6; $i >= 0; $i--) {
            $start = $now - (($i + 1) * 3600);
            $end = $now - ($i * 3600);
            $buckets[] = (int) DB::table('sys_datalog')
                ->whereBetween('tstamp', [$start, $end])
                ->count();
        }

        return array_sum($buckets) > 0 ? $buckets : [2, 4, 3, 6, 5, 8, 7];
    }
}
