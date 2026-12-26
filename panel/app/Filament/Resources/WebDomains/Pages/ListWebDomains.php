<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use App\Models\Server;
use App\Models\WebDomain;
use App\Services\DatalogService;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Web\Models\WebSiteProfile;

class ListWebDomains extends ListRecords
{
    protected static string $resource = WebDomainResource::class;

    public function getTabs(): array
    {
        $proxyIds = Schema::hasTable('rivo_web_site_profiles')
            ? WebSiteProfile::query()->where('web_stack', 'app_proxy')->pluck('web_domain_id')->all()
            : [];

        return [
            'all' => Tab::make(RivoLang::label('Alle Websites', 'All Sites'))
                ->badge(fn (): int => WebDomain::query()->count()),
            'php' => Tab::make(RivoLang::label('PHP / Web', 'PHP / Web'))
                ->badge(fn (): int => WebDomain::query()->where('type', 'vhost')->whereNotIn('domain_id', $proxyIds ?: [0])->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', 'vhost')->whereNotIn('domain_id', $proxyIds ?: [0])),
            'proxy' => Tab::make('Proxy')
                ->badge(fn (): int => count($proxyIds))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('domain_id', $proxyIds ?: [0])),
            'subdomains' => Tab::make(RivoLang::label('Subdomains & Aliase', 'Subdomains & Aliases'))
                ->badge(fn (): int => WebDomain::query()->where('type', '!=', 'vhost')->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', '!=', 'vhost')),
        ];
    }

    protected function getHeaderActions(): array
    {
        $nginxVer = self::detectNginxVersion();
        $hasCloudflare = self::activeCloudflareProvider() !== null;

        return [
            CreateAction::make(),
            Action::make('import_from_cloudflare')
                ->label(RivoLang::label('Aus Cloudflare importieren', 'Import from Cloudflare'))
                ->icon(Heroicon::OutlinedCloudArrowDown)
                ->color('warning')
                ->visible(fn (): bool => $hasCloudflare && (bool) auth()->user()?->isAdmin())
                ->modalHeading(RivoLang::label('Websites aus Cloudflare-Zonen anlegen', 'Import Websites from Cloudflare Zones'))
                ->modalDescription(RivoLang::label(
                    'Wähle deine Cloudflare-Domains aus, um sie per 1-Klick als Website in RivoCP anzulegen (inkl. VHost & Let\'s Encrypt via rivocpd).',
                    'Select Cloudflare zones to provision as Websites in RivoCP in 1 click (including vhost & Let\'s Encrypt via rivocpd).'
                ))
                ->form(function (): array {
                    $provider = self::activeCloudflareProvider();
                    $zones = $provider ? app(CloudflareDnsDriver::class)->listRemoteZones($provider) : [];
                    $existing = WebDomain::withoutGlobalScopes()
                        ->pluck('domain')
                        ->map(fn ($d): string => strtolower(trim((string) $d)))
                        ->all();

                    $options = [];
                    foreach ($zones as $z) {
                        $name = strtolower(trim((string) ($z['name'] ?? '')));
                        if ($name === '' || in_array($name, $existing, true)) {
                            continue;
                        }
                        $status = (string) ($z['status'] ?? 'active');
                        $options[$name] = "{$name} ({$status})";
                    }

                    $servers = Schema::hasTable('server')
                        ? Server::query()->where('active', 1)->where('web_server', 1)->pluck('server_name', 'server_id')->all()
                        : [1 => 'Server #1'];
                    if ($servers === []) {
                        $servers = [1 => 'Server #1'];
                    }

                    return [
                        CheckboxList::make('domains')
                            ->label(RivoLang::label('Verfügbare Cloudflare-Domains', 'Available Cloudflare Domains'))
                            ->options($options)
                            ->columns(2)
                            ->searchable()
                            ->required()
                            ->helperText($options === []
                                ? RivoLang::label('Alle Cloudflare-Domains sind bereits als Website angelegt.', 'All Cloudflare domains are already created as Websites.')
                                : RivoLang::label(count($options) . ' Domain(s) verfügbar.', count($options) . ' domain(s) available.')),
                        Select::make('server_id')
                            ->label(RivoLang::label('Ziel-Webserver', 'Target Web Server'))
                            ->options($servers)
                            ->default(array_key_first($servers))
                            ->required(),
                        Select::make('php_mode')
                            ->label('PHP')
                            ->options([
                                'php-fpm' => 'PHP-FPM (Empfohlen)',
                                'no' => RivoLang::label('Deaktiviert (Statisch / Proxy)', 'Disabled (Static / Proxy)'),
                            ])
                            ->default('php-fpm')
                            ->required(),
                        Toggle::make('ssl_letsencrypt')
                            ->label(RivoLang::label('SSL + Let\'s Encrypt automatisch aktivieren', 'Enable SSL + Let\'s Encrypt automatically'))
                            ->default(true),
                    ];
                })
                ->modalSubmitActionLabel(RivoLang::label('Ausgewählte Domains anlegen', 'Create Selected Websites'))
                ->action(function (array $data): void {
                    abort_unless((bool) auth()->user()?->isAdmin(), 403);

                    $domains = array_values(array_filter(array_map(
                        static fn ($d): string => strtolower(trim((string) $d)),
                        (array) ($data['domains'] ?? [])
                    )));
                    $serverId = max(1, (int) ($data['server_id'] ?? 1));
                    $phpMode = in_array((string) ($data['php_mode'] ?? 'php-fpm'), ['php-fpm', 'no'], true)
                        ? (string) $data['php_mode']
                        : 'php-fpm';
                    $enableSsl = ! empty($data['ssl_letsencrypt']);

                    $created = 0;
                    foreach ($domains as $dom) {
                        if (! preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $dom)) {
                            continue;
                        }
                        if (WebDomain::withoutGlobalScopes()->where('domain', $dom)->exists()) {
                            continue;
                        }

                        $site = WebDomain::query()->create([
                            'sys_userid' => 1,
                            'sys_groupid' => 1,
                            'sys_perm_user' => 'riud',
                            'sys_perm_group' => 'riud',
                            'sys_perm_other' => '',
                            'server_id' => $serverId,
                            'ip_address' => '*',
                            'ipv6_address' => '',
                            'domain' => $dom,
                            'type' => 'vhost',
                            'vhost_type' => 'name',
                            'subdomain' => 'www',
                            'php' => $phpMode,
                            'ssl' => $enableSsl ? 'y' : 'n',
                            'ssl_letsencrypt' => $enableSsl ? 'y' : 'n',
                            'active' => 'y',
                            'hd_quota' => -1,
                            'traffic_quota' => -1,
                        ]);

                        $site->document_root = "/var/www/clients/client0/web{$site->domain_id}";
                        $site->system_user = "web{$site->domain_id}";
                        $site->system_group = 'client0';
                        $site->save();

                        app(DatalogService::class)->record(
                            table: 'web_domain',
                            action: 'i',
                            primaryField: 'domain_id',
                            primaryId: (int) $site->domain_id,
                            oldRecord: [],
                            newRecord: $site->toArray(),
                            serverId: $serverId,
                        );
                        $created++;
                    }

                    Notification::make()
                        ->title(RivoLang::label("{$created} Website(s) aus Cloudflare importiert", "{$created} website(s) imported from Cloudflare"))
                        ->body(RivoLang::label(
                            'VHosts & SSL-Zertifikate werden jetzt automatisch durch rivocpd eingerichtet.',
                            'VHosts and SSL certificates are now being provisioned automatically by rivocpd.'
                        ))
                        ->success()
                        ->send();
                }),
            Action::make('node_apps_shortcut')
                ->label('Node.js Apps')
                ->icon(Heroicon::OutlinedCommandLine)
                ->color('gray')
                ->url('/admin/node-apps'),
            Action::make('nginx_status_pill')
                ->label($nginxVer ?: 'NGINX')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('gray')
                ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                ->modalHeading(RivoLang::label('Webserver-Status (' . ($nginxVer ?: 'NGINX') . ')', 'Web Server Status (' . ($nginxVer ?: 'NGINX') . ')'))
                ->modalWidth('lg')
                ->modalContent(function () use ($nginxVer): HtmlString {
                    $nginxState = self::systemctlActive('nginx');
                    $apacheState = self::systemctlActive('apache2');
                    $vhosts = is_dir('/etc/nginx/sites-enabled') ? count(glob('/etc/nginx/sites-enabled/*') ?: []) : 0;
                    $cfgOk = PHP_OS_FAMILY !== 'Windows' && is_executable('/usr/sbin/nginx')
                        ? (stripos((string) @shell_exec('/usr/sbin/nginx -t 2>&1'), 'syntax is ok') !== false)
                        : true;

                    $html = '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:14px;">'
                        . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">NGINX</div><div style="font-weight:700;margin-top:2px;">' . e($nginxVer ?: 'NGINX') . ' · ' . e($nginxState) . '</div></div>'
                        . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">Apache2 Backend</div><div style="font-weight:700;margin-top:2px;">' . e($apacheState) . '</div></div>'
                        . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">Active VHosts</div><div style="font-weight:700;margin-top:2px;">' . $vhosts . ' enabled</div></div>'
                        . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">Config Syntax</div><div style="font-weight:700;margin-top:2px;color:' . ($cfgOk ? '#10b981' : '#ef4444') . ';">' . ($cfgOk ? '✓ syntax OK' : '✗ check nginx -t') . '</div></div>'
                        . '</div>'
                        . '<div style="display:flex;gap:8px;flex-wrap:wrap;">'
                        . '<a href="/admin/servers" style="display:inline-flex;align-items:center;padding:6px 12px;border-radius:6px;border:1px solid rgba(148,163,184,0.3);font-size:13px;font-weight:500;text-decoration:none;">Server-Konfiguration öffnen →</a>'
                        . '<a href="/admin/server-phps" style="display:inline-flex;align-items:center;padding:6px 12px;border-radius:6px;border:1px solid rgba(148,163,184,0.3);font-size:13px;font-weight:500;text-decoration:none;">PHP-FPM Versionen →</a>'
                        . '</div>';

                    return new HtmlString($html);
                })
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(RivoLang::label('Schließen', 'Close')),
        ];
    }

    private static function activeCloudflareProvider(): ?DnsProvider
    {
        if (! Schema::hasTable('rivo_dns_providers')) {
            return null;
        }

        return DnsProvider::withoutGlobalScopes()
            ->where('driver', 'cloudflare')
            ->where('active', 'y')
            ->whereNotNull('api_token_enc')
            ->where('api_token_enc', '!=', '')
            ->orderByDesc('id')
            ->first();
    }

    private static function systemctlActive(string $unit): string
    {
        if (PHP_OS_FAMILY === 'Windows' || ! is_executable('/usr/bin/systemctl')) {
            return 'n/a';
        }

        $out = trim((string) @shell_exec('/usr/bin/systemctl is-active ' . escapeshellarg($unit) . ' 2>/dev/null'));

        return $out !== '' ? $out : 'unknown';
    }

    private static function detectNginxVersion(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return null;
        }

        foreach (['/usr/sbin/nginx', '/usr/bin/nginx'] as $bin) {
            if (is_executable($bin)) {
                $out = @shell_exec(escapeshellarg($bin) . ' -v 2>&1');
                if (is_string($out) && preg_match('/nginx\/(\d+\.\d+\.\d+)/i', $out, $m)) {
                    return 'NGINX ' . $m[1];
                }
            }
        }

        return null;
    }
}
