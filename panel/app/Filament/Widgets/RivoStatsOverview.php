<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\SecurityAuditPage;
use App\Filament\Resources\MailDomains\MailDomainResource;
use App\Filament\Resources\Servers\ServerResource;
use App\Filament\Resources\WebDomains\WebDomainResource;
use App\Models\Client;
use App\Models\DnsZone;
use App\Models\MailDomain;
use App\Models\MailUser;
use App\Models\SecurityAudit;
use App\Models\Server;
use App\Models\WebDatabase;
use App\Models\WebDomain;
use App\Support\DnsModeResolver;
use App\Support\RivoLang;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;
use RivoCP\CrowdSec\Models\CrowdSecDecision;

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
            'lg' => 4,
        ];
    }

    protected function getStats(): array
    {
        $websites = WebDomain::query()->where('type', 'vhost')->count();
        $databases = WebDatabase::query()->count();
        $clients = Client::query()->count();
        $mailDomains = MailDomain::query()->where('active', 'y')->count();
        $mailboxes = MailUser::query()->count();
        $dnsZones = DnsZone::query()->where('active', 'Y')->count();
        $servers = Server::query()->where('active', 1)->count();
        $cfActive = DnsModeResolver::isCloudflareActive();

        // Security KPI: latest TLS grade / Lynis score + active CrowdSec bans
        $securityValue = RivoLang::label('Aktiv', 'Active');
        $securityDesc = RivoLang::label('Security Audit & CrowdSec', 'Security Audit & CrowdSec');
        $securityColor = 'success';

        try {
            $latestAudit = Schema::hasTable('rivo_security_audits')
                ? SecurityAudit::query()->where('status', 'completed')->whereNotNull('score')->orderByDesc('id')->first()
                : null;
            $activeBans = Schema::hasTable('rivo_crowdsec_decisions')
                ? CrowdSecDecision::query()->count()
                : 0;

            if ($latestAudit) {
                $gradePart = $latestAudit->grade ? " ({$latestAudit->grade})" : '';
                $securityValue = "{$latestAudit->score}/100{$gradePart}";
                $securityColor = $latestAudit->score >= 80 ? 'success' : ($latestAudit->score >= 60 ? 'warning' : 'danger');
            }
            $securityDesc = RivoLang::label(
                "CrowdSec: {$activeBans} aktive Sperre(n) · Klick für Audit",
                "CrowdSec: {$activeBans} active ban(s) · Click for Audit"
            );
        } catch (\Throwable) {
            // Keep safe defaults
        }

        return [
            Stat::make(
                RivoLang::label('Websites & Datenbanken', 'Websites & Databases'),
                "{$websites} / {$databases}"
            )
                ->description(RivoLang::label("{$clients} Kunde(n) · Klick für Übersicht", "{$clients} client(s) · Click to manage"))
                ->descriptionIcon(Heroicon::OutlinedGlobeAlt)
                ->color('primary')
                ->url(WebDomainResource::getUrl()),

            Stat::make(
                RivoLang::label('E-Mail & Postfächer', 'Mail & Mailboxes'),
                "{$mailDomains} / {$mailboxes}"
            )
                ->description(RivoLang::label('Aktive Mail-Domains & Postfächer', 'Active mail domains & mailboxes'))
                ->descriptionIcon(Heroicon::OutlinedEnvelope)
                ->color('success')
                ->url(MailDomainResource::getUrl()),

            Stat::make(
                RivoLang::label('Sicherheit & Audit', 'Security & Audit'),
                $securityValue
            )
                ->description($securityDesc)
                ->descriptionIcon(Heroicon::OutlinedShieldCheck)
                ->color($securityColor)
                ->url(SecurityAuditPage::getUrl()),

            Stat::make(
                RivoLang::label('Server & DNS', 'Servers & DNS'),
                $servers . ' ' . ($cfActive ? '· Cloudflare' : '· BIND9')
            )
                ->description(RivoLang::label(
                    "{$dnsZones} aktive DNS-Zone(n) · Server verwalten",
                    "{$dnsZones} active DNS zone(s) · Manage servers"
                ))
                ->descriptionIcon(Heroicon::OutlinedServerStack)
                ->color('info')
                ->url(ServerResource::getUrl()),
        ];
    }
}
