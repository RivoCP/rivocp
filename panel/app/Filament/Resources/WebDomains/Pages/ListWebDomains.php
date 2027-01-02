<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use App\Models\Server;
use App\Models\WebDomain;
use App\Services\DatalogService;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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
        $profileProxyIds = Schema::hasTable('rivo_web_site_profiles')
            ? WebSiteProfile::query()->where('web_stack', 'app_proxy')->pluck('web_domain_id')->all()
            : [];
        $hasRedirectCols = Schema::hasColumn('web_domain', 'redirect_type')
            && Schema::hasColumn('web_domain', 'redirect_path');
        $redirectProxyIds = $hasRedirectCols
            ? WebDomain::query()
                ->where('type', 'vhost')
                ->whereRaw("LOWER(COALESCE(redirect_type, '')) = 'proxy'")
                ->pluck('domain_id')
                ->all()
            : [];
        $proxyIds = array_values(array_unique(array_merge($profileProxyIds, $redirectProxyIds)));

        $redirectIds = $hasRedirectCols
            ? WebDomain::query()
                ->where('type', 'vhost')
                ->whereNotIn('domain_id', $proxyIds ?: [0])
                ->whereRaw("COALESCE(redirect_type, '') NOT IN ('', 'no', 'proxy')")
                ->whereRaw("TRIM(COALESCE(redirect_path, '')) != ''")
                ->pluck('domain_id')
                ->all()
            : [];

        $excludeFromPhp = array_values(array_unique(array_merge($proxyIds, $redirectIds)));

        return [
            'all' => Tab::make(RivoLang::label('Alle Websites', 'All Sites'))
                ->badge(fn (): int => WebDomain::query()->count()),
            'php' => Tab::make(RivoLang::label('PHP / Web', 'PHP / Web'))
                ->badge(fn (): int => WebDomain::query()->where('type', 'vhost')->whereNotIn('domain_id', $excludeFromPhp ?: [0])->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', 'vhost')->whereNotIn('domain_id', $excludeFromPhp ?: [0])),
            'redirects' => Tab::make(RivoLang::label('Weiterleitungen', 'Redirects'))
                ->badge(fn (): int => count($redirectIds))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('domain_id', $redirectIds ?: [0])),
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

                    $parentWebsites = WebDomain::withoutGlobalScopes()
                        ->where('type', 'vhost')
                        ->orderBy('domain')
                        ->pluck('domain', 'domain_id')
                        ->all();

                    return [
                        CheckboxList::make('domains')
                            ->label(RivoLang::label('Verfügbare Cloudflare-Domains', 'Available Cloudflare Domains'))
                            ->options($options)
                            ->columns(2)
                            ->searchable()
                            ->live()
                            ->required()
                            ->helperText($options === []
                                ? RivoLang::label('Alle Cloudflare-Domains sind bereits als Website angelegt.', 'All Cloudflare domains are already created as Websites.')
                                : RivoLang::label(count($options) . ' Domain(s) verfügbar.', count($options) . ' domain(s) available.')),
                        Placeholder::make('dns_preflight')
                            ->label(RivoLang::label('Cloudflare DNS Pre-Flight Prüfung', 'Cloudflare DNS Pre-Flight Check'))
                            ->visible(fn (Get $get): bool => count((array) ($get('domains') ?? [])) > 0)
                            ->content(function (Get $get): HtmlString {
                                $selected = array_values(array_filter(array_map(
                                    static fn ($d): string => strtolower(trim((string) $d)),
                                    (array) ($get('domains') ?? [])
                                )));
                                $serverId = max(1, (int) ($get('server_id') ?? 1));
                                $checkSsl = (bool) ($get('ssl_letsencrypt') ?? true);
                                $ips = self::resolveServerPublicIps($serverId);
                                $provider = self::activeCloudflareProvider();

                                if (! $provider || $ips['ipv4'] === '') {
                                    return new HtmlString(
                                        '<div style="padding:10px 12px;border-radius:8px;border:1px solid #cbd5e1;font-size:12px;color:#475569;">'
                                        . e(RivoLang::label('Server-IP konnte nicht ermittelt werden — DNS-Prüfung übersprungen.', 'Could not detect server IP — DNS check skipped.'))
                                        . '</div>'
                                    );
                                }

                                $audit = app(CloudflareDnsDriver::class)->auditWebDnsForDomains(
                                    $provider,
                                    $selected,
                                    $ips['ipv4'],
                                    $ips['ipv6'] !== '' ? $ips['ipv6'] : null,
                                    $checkSsl
                                );

                                $errorDomains = 0;
                                $warnDomains = 0;
                                $rowsHtml = '';
                                foreach ($audit as $dom => $res) {
                                    if ($res['ok']) {
                                        $rowsHtml .= '<div style="display:flex;align-items:center;gap:6px;padding:4px 0;font-size:12px;color:#15803d;">'
                                            . '<span>✓</span><strong>' . e($dom) . '</strong>'
                                            . '<span style="color:#475569;">(' . e(RivoLang::label('DNS korrekt', 'DNS OK')) . ' → ' . e($ips['ipv4']) . ')</span></div>';
                                        continue;
                                    }
                                    if ($res['has_errors']) {
                                        $errorDomains++;
                                    } else {
                                        $warnDomains++;
                                    }
                                    $badgeColor = $res['has_errors'] ? '#b91c1c' : '#b45309';
                                    $icon = $res['has_errors'] ? '✗' : '⚠';
                                    $rowsHtml .= '<div style="padding:5px 0;border-top:1px solid rgba(148,163,184,0.2);font-size:12px;">'
                                        . '<div style="font-weight:600;color:' . $badgeColor . ';">' . $icon . ' ' . e($dom) . '</div>';
                                    foreach ($res['issues'] as $iss) {
                                        $c = $iss['severity'] === 'error' ? '#dc2626' : '#d97706';
                                        $rowsHtml .= '<div style="padding-left:16px;color:' . $c . ';">• ' . e($iss['message']) . '</div>';
                                    }
                                    $rowsHtml .= '</div>';
                                }

                                $hasProblems = $errorDomains > 0 || $warnDomains > 0;
                                $border = $errorDomains > 0 ? '#fca5a5' : ($warnDomains > 0 ? '#fcd34d' : '#86efac');
                                $bg = $errorDomains > 0 ? 'rgba(254,226,226,0.45)' : ($warnDomains > 0 ? 'rgba(254,243,199,0.45)' : 'rgba(220,252,231,0.45)');
                                $summary = ! $hasProblems
                                    ? RivoLang::label(
                                        'Alle ausgewählten Domains zeigen korrekt auf diesen Server (' . $ips['ipv4'] . ').',
                                        'All selected domains point correctly to this server (' . $ips['ipv4'] . ').'
                                    )
                                    : RivoLang::label(
                                        "{$errorDomains} Domain(s) mit DNS-Fehlern, {$warnDomains} mit Proxy-Warnung (Ziel-IP: {$ips['ipv4']}). Unten aktivieren, um vor dem Import automatisch zu fixen.",
                                        "{$errorDomains} domain(s) with DNS errors, {$warnDomains} with proxy warnings (Target IP: {$ips['ipv4']}). Enable auto-fix below before importing."
                                    );

                                return new HtmlString(
                                    '<div style="padding:10px 12px;border-radius:10px;border:1px solid ' . $border . ';background:' . $bg . ';">'
                                    . '<div style="font-size:12px;font-weight:600;margin-bottom:6px;color:#0f172a;">' . e($summary) . '</div>'
                                    . $rowsHtml
                                    . '</div>'
                                );
                            }),
                        Toggle::make('auto_fix_dns')
                            ->label(RivoLang::label('Erkannte DNS-Probleme vor dem Import automatisch in Cloudflare beheben', 'Automatically fix detected DNS issues in Cloudflare before import'))
                            ->helperText(RivoLang::label(
                                'Setzt fehlende/falsche A- & AAAA-Records (@ und www) direkt über die Cloudflare-API auf diesen Server, bevor VHost & Let\'s Encrypt erstellt werden.',
                                'Updates missing or mismatched A/AAAA records (@ and www) via Cloudflare API to point to this server before provisioning vhosts and Let\'s Encrypt.'
                            ))
                            ->default(true)
                            ->visible(fn (Get $get): bool => count((array) ($get('domains') ?? [])) > 0),
                        Toggle::make('disable_cf_proxy_for_ssl')
                            ->label(RivoLang::label('Cloudflare-Proxy (Orange Cloud) für Let\'s Encrypt auf DNS-Only umstellen', 'Switch Cloudflare Proxy (Orange Cloud) to DNS-Only for Let\'s Encrypt'))
                            ->helperText(RivoLang::label(
                                'Verhindert 404/Redirect-Fehler bei der Let\'s Encrypt HTTP-01 Validierung durch Cloudflare Proxy.',
                                'Prevents 404/redirect failures during Let\'s Encrypt HTTP-01 validation behind Cloudflare Proxy.'
                            ))
                            ->default(true)
                            ->visible(fn (Get $get): bool => count((array) ($get('domains') ?? [])) > 0 && (bool) ($get('auto_fix_dns') ?? true) && (bool) ($get('ssl_letsencrypt') ?? true)),
                        Select::make('domain_type')
                            ->label(RivoLang::label('Anlegen als', 'Create as'))
                            ->options([
                                'vhost' => RivoLang::label('Eigenständige Website (VHost)', 'Dedicated Website (VHost)'),
                                'proxy' => RivoLang::label('Reverse Proxy (NGINX → Ziel-URL / Port)', 'Reverse Proxy (NGINX → Target URL / Port)'),
                                'redirect' => RivoLang::label('Weiterleitung auf beliebige Domain / URL (301 / 302)', 'Redirect to any Domain / URL (301 / 302)'),
                                'alias' => RivoLang::label('Alias-Domain (auf bestehende Website)', 'Alias Domain (points to existing Website)'),
                                'vhostalias' => RivoLang::label('VHost-Alias (eigener VHost auf bestehende Website)', 'VHost Alias (separate VHost on existing Website)'),
                            ])
                            ->default('vhost')
                            ->live()
                            ->required(),
                        TextInput::make('proxy_target_url')
                            ->label(RivoLang::label('Reverse-Proxy Ziel-URL', 'Reverse Proxy Target URL'))
                            ->placeholder('http://127.0.0.1:3000')
                            ->visible(fn (Get $get): bool => (string) ($get('domain_type') ?? 'vhost') === 'proxy')
                            ->required(fn (Get $get): bool => (string) ($get('domain_type') ?? 'vhost') === 'proxy')
                            ->helperText(RivoLang::label(
                                'NGINX proxyt direkt inkl. WebSockets & HTTP/3 an dieses Ziel (funktioniert auch im Hybrid-Modus).',
                                'NGINX proxies directly including WebSockets & HTTP/3 to this upstream (works in Hybrid mode too).'
                            )),
                        TextInput::make('redirect_target_url')
                            ->label(RivoLang::label('Ziel-URL / Ziel-Domain', 'Target URL / Domain'))
                            ->placeholder('https://ziel-domain.de')
                            ->visible(fn (Get $get): bool => (string) ($get('domain_type') ?? 'vhost') === 'redirect')
                            ->required(fn (Get $get): bool => (string) ($get('domain_type') ?? 'vhost') === 'redirect')
                            ->helperText(RivoLang::label('Alle Aufrufe der ausgewählten Domains werden auf diese URL weitergeleitet (z. B. https://goover.dev oder https://oldnoob.live).', 'All requests to selected domains will redirect to this URL (e.g. https://example.com).')),
                        Select::make('custom_redirect_type')
                            ->label(RivoLang::label('Weiterleitungs-Typ', 'Redirect Type'))
                            ->options([
                                'R=301' => RivoLang::label('301 Permanent Redirect (Empfohlen / SEO)', '301 Permanent Redirect (Recommended / SEO)'),
                                'R' => RivoLang::label('302 Temporärer Redirect', '302 Temporary Redirect'),
                            ])
                            ->default('R=301')
                            ->visible(fn (Get $get): bool => (string) ($get('domain_type') ?? 'vhost') === 'redirect')
                            ->required(fn (Get $get): bool => (string) ($get('domain_type') ?? 'vhost') === 'redirect'),
                        Select::make('parent_domain_id')
                            ->label(RivoLang::label('Ziel-Website (Parent Domain)', 'Target Website (Parent Domain)'))
                            ->options($parentWebsites)
                            ->searchable()
                            ->visible(fn (Get $get): bool => in_array((string) ($get('domain_type') ?? 'vhost'), ['alias', 'vhostalias'], true))
                            ->required(fn (Get $get): bool => in_array((string) ($get('domain_type') ?? 'vhost'), ['alias', 'vhostalias'], true))
                            ->helperText($parentWebsites === []
                                ? RivoLang::label('Bitte zuerst mindestens eine Haupt-Website (VHost) anlegen.', 'Please create at least one primary Website (VHost) first.')
                                : RivoLang::label('Die ausgewählten Domains werden als Alias dieser Website zugeordnet.', 'Selected domains will be linked as aliases to this website.')),
                        Select::make('alias_redirect_type')
                            ->label(RivoLang::label('Alias-Weiterleitung', 'Alias Redirect'))
                            ->options([
                                '' => RivoLang::label('Keine (gleicher Inhalt unter Alias-Domain)', 'None (serve same content under alias domain)'),
                                'R=301' => RivoLang::label('301 Permanent Redirect auf Ziel-Website', '301 Permanent Redirect to target website'),
                                'R' => RivoLang::label('302 Temporärer Redirect auf Ziel-Website', '302 Temporary Redirect to target website'),
                            ])
                            ->default('')
                            ->visible(fn (Get $get): bool => in_array((string) ($get('domain_type') ?? 'vhost'), ['alias', 'vhostalias'], true)),
                        Select::make('server_id')
                            ->label(RivoLang::label('Ziel-Webserver', 'Target Web Server'))
                            ->options($servers)
                            ->default(array_key_first($servers))
                            ->live()
                            ->visible(fn (Get $get): bool => in_array((string) ($get('domain_type') ?? 'vhost'), ['vhost', 'proxy', 'redirect'], true))
                            ->required(fn (Get $get): bool => in_array((string) ($get('domain_type') ?? 'vhost'), ['vhost', 'proxy', 'redirect'], true)),
                        Select::make('php_mode')
                            ->label('PHP')
                            ->options([
                                'php-fpm' => 'PHP-FPM (Empfohlen)',
                                'no' => RivoLang::label('Deaktiviert (Statisch / Proxy)', 'Disabled (Static / Proxy)'),
                            ])
                            ->default('php-fpm')
                            ->visible(fn (Get $get): bool => (string) ($get('domain_type') ?? 'vhost') === 'vhost')
                            ->required(fn (Get $get): bool => (string) ($get('domain_type') ?? 'vhost') === 'vhost'),
                        Toggle::make('ssl_letsencrypt')
                            ->label(RivoLang::label('SSL + Let\'s Encrypt automatisch aktivieren', 'Enable SSL + Let\'s Encrypt automatically'))
                            ->live()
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
                    $domainType = in_array((string) ($data['domain_type'] ?? 'vhost'), ['vhost', 'proxy', 'redirect', 'alias', 'vhostalias'], true)
                        ? (string) $data['domain_type']
                        : 'vhost';
                    $isCustomRedirect = $domainType === 'redirect';
                    $isProxy = $domainType === 'proxy';
                    $storedType = ($isCustomRedirect || $isProxy) ? 'vhost' : $domainType;

                    $parent = null;
                    if (in_array($domainType, ['alias', 'vhostalias'], true)) {
                        $parent = WebDomain::withoutGlobalScopes()
                            ->where('domain_id', (int) ($data['parent_domain_id'] ?? 0))
                            ->where('type', 'vhost')
                            ->first();
                        if (! $parent) {
                            Notification::make()
                                ->title(RivoLang::label('Ziel-Website nicht gefunden', 'Target website not found'))
                                ->danger()
                                ->send();

                            return;
                        }
                    }

                    $serverId = $parent ? max(1, (int) $parent->server_id) : max(1, (int) ($data['server_id'] ?? 1));
                    $phpMode = ($isCustomRedirect || $isProxy)
                        ? 'no'
                        : ($parent
                            ? (string) ($parent->php ?: 'php-fpm')
                            : (in_array((string) ($data['php_mode'] ?? 'php-fpm'), ['php-fpm', 'no'], true)
                                ? (string) $data['php_mode']
                                : 'php-fpm'));
                    $enableSsl = ! empty($data['ssl_letsencrypt']);

                    $redirectType = '';
                    $redirectPath = '';
                    if ($isProxy) {
                        $rawProxy = trim((string) ($data['proxy_target_url'] ?? ''));
                        if ($rawProxy !== '' && ! preg_match('#^https?://#i', $rawProxy)) {
                            $rawProxy = 'http://' . ltrim($rawProxy, '/');
                        }
                        if (! filter_var($rawProxy, FILTER_VALIDATE_URL)) {
                            Notification::make()
                                ->title(RivoLang::label('Ungültige Proxy-Ziel-URL', 'Invalid Proxy Target URL'))
                                ->body(RivoLang::label('Bitte eine gültige Ziel-URL angeben (z. B. http://127.0.0.1:3000).', 'Please enter a valid target URL (e.g. http://127.0.0.1:3000).'))
                                ->danger()
                                ->send();

                            return;
                        }
                        $redirectType = 'proxy';
                        $redirectPath = rtrim($rawProxy, '/');
                    } elseif ($isCustomRedirect) {
                        $rawTarget = trim((string) ($data['redirect_target_url'] ?? ''));
                        if ($rawTarget !== '' && ! preg_match('#^https?://#i', $rawTarget)) {
                            $rawTarget = 'https://' . ltrim($rawTarget, '/');
                        }
                        if (! filter_var($rawTarget, FILTER_VALIDATE_URL)) {
                            Notification::make()
                                ->title(RivoLang::label('Ungültige Ziel-URL', 'Invalid Target URL'))
                                ->body(RivoLang::label('Bitte eine gültige Ziel-URL angeben (z. B. https://ziel-domain.de).', 'Please enter a valid target URL (e.g. https://example.com).'))
                                ->danger()
                                ->send();

                            return;
                        }
                        $redirectType = in_array((string) ($data['custom_redirect_type'] ?? 'R=301'), ['R=301', 'R'], true)
                            ? (string) $data['custom_redirect_type']
                            : 'R=301';
                        $redirectPath = rtrim($rawTarget, '/');
                    } elseif ($parent) {
                        $redirectType = in_array((string) ($data['alias_redirect_type'] ?? ''), ['', 'R=301', 'R'], true)
                            ? (string) ($data['alias_redirect_type'] ?? '')
                            : '';
                        $redirectPath = $redirectType !== '' ? 'https://' . $parent->domain : '';
                    }

                    // Pre-Import Cloudflare DNS Auto-Fix (before provisioning vhosts / Let's Encrypt)
                    $dnsFixedChanges = 0;
                    $dnsFixErrors = [];
                    $cfProvider = self::activeCloudflareProvider();
                    if ($cfProvider && ! empty($data['auto_fix_dns']) && $domains !== []) {
                        $ips = self::resolveServerPublicIps($serverId);
                        if ($ips['ipv4'] !== '') {
                            try {
                                $fixRes = app(CloudflareDnsDriver::class)->fixWebDnsForDomains(
                                    $cfProvider,
                                    $domains,
                                    $ips['ipv4'],
                                    $ips['ipv6'] !== '' ? $ips['ipv6'] : null,
                                    $enableSsl && ! empty($data['disable_cf_proxy_for_ssl'])
                                );
                                $dnsFixedChanges = (int) ($fixRes['changes'] ?? 0);
                                $dnsFixErrors = (array) ($fixRes['errors'] ?? []);
                                if ($dnsFixedChanges > 0) {
                                    sleep(2);
                                }
                            } catch (\Throwable $e) {
                                $dnsFixErrors[] = $e->getMessage();
                            }
                        }
                    }

                    $created = 0;
                    $createdDomains = [];
                    foreach ($domains as $dom) {
                        if (! preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $dom)) {
                            continue;
                        }
                        if (WebDomain::withoutGlobalScopes()->where('domain', $dom)->exists()) {
                            continue;
                        }

                        // Avoid emitting 3 duplicate sys_datalog jobs (create + save + explicit record)
                        $site = WebDomain::withoutEvents(function () use (
                            $serverId,
                            $parent,
                            $dom,
                            $storedType,
                            $phpMode,
                            $redirectType,
                            $redirectPath,
                            $enableSsl
                        ): WebDomain {
                            $site = WebDomain::query()->create([
                                'sys_userid' => 1,
                                'sys_groupid' => 1,
                                'sys_perm_user' => 'riud',
                                'sys_perm_group' => 'riud',
                                'sys_perm_other' => '',
                                'server_id' => $serverId,
                                'parent_domain_id' => $parent ? (int) $parent->domain_id : 0,
                                'ip_address' => '*',
                                'ipv6_address' => '',
                                'domain' => $dom,
                                'type' => $storedType,
                                'vhost_type' => 'name',
                                'subdomain' => 'www',
                                'php' => $phpMode,
                                'redirect_type' => $redirectType,
                                'redirect_path' => $redirectPath,
                                'ssl' => $enableSsl ? 'y' : 'n',
                                'ssl_letsencrypt' => $enableSsl ? 'y' : 'n',
                                'rewrite_to_https' => $enableSsl ? 'y' : 'n',
                                'active' => 'y',
                                'hd_quota' => -1,
                                'traffic_quota' => -1,
                            ]);

                            if ($parent) {
                                $site->document_root = (string) ($parent->document_root ?: "/var/www/clients/client0/web{$parent->domain_id}");
                                $site->system_user = (string) ($parent->system_user ?: "web{$parent->domain_id}");
                                $site->system_group = (string) ($parent->system_group ?: 'client0');
                            } else {
                                $site->document_root = "/var/www/clients/client0/web{$site->domain_id}";
                                $site->system_user = "web{$site->domain_id}";
                                $site->system_group = 'client0';
                            }
                            if (Schema::hasColumn('web_domain', 'php_open_basedir') && empty($site->php_open_basedir)) {
                                $dr = $site->document_root;
                                $site->php_open_basedir = "{$dr}/web:{$dr}/private:{$dr}/tmp:/var/www/{$dom}/web:/usr/share/php:/tmp:/dev/random:/dev/urandom";
                            }
                            $site->save();

                            return $site;
                        });

                        app(DatalogService::class)->record(
                            table: 'web_domain',
                            action: 'i',
                            primaryField: 'domain_id',
                            primaryId: (int) $site->domain_id,
                            oldRecord: [],
                            newRecord: $site->toArray(),
                            serverId: $serverId,
                        );
                        $createdDomains[] = $dom;
                        $created++;
                    }

                    // Automatically import & sync Cloudflare DNS zones + records for newly created websites
                    $dnsRecordsImported = 0;
                    if ($createdDomains !== [] && $cfProvider) {
                        try {
                            $syncRes = app(CloudflareDnsDriver::class)->importManagedZones($cfProvider, $serverId, $createdDomains);
                            $dnsRecordsImported = (int) ($syncRes['records'] ?? 0);
                        } catch (\Throwable) {
                            // Best-effort DNS import; website provisioning still succeeds
                        }
                    }

                    $typeLabelDe = $domainType === 'vhost' ? 'Website(s)' : ($isCustomRedirect ? 'Weiterleitung(en)' : 'Alias-Domain(s)');
                    $typeLabelEn = $domainType === 'vhost' ? 'website(s)' : ($isCustomRedirect ? 'redirect(s)' : 'alias domain(s)');
                    $fixNoteDe = $dnsFixedChanges > 0 ? " {$dnsFixedChanges} DNS-Eintrag/Einträge vorab in Cloudflare korrigiert." : '';
                    $fixNoteEn = $dnsFixedChanges > 0 ? " Fixed {$dnsFixedChanges} DNS record(s) in Cloudflare beforehand." : '';
                    $dnsNoteDe = $dnsRecordsImported > 0 ? " ({$dnsRecordsImported} DNS-Einträge aus Cloudflare eingelesen)" : '';
                    $dnsNoteEn = $dnsRecordsImported > 0 ? " ({$dnsRecordsImported} Cloudflare DNS records imported)" : '';
                    $errNoteDe = $dnsFixErrors !== [] ? ' Hinweise: ' . implode('; ', array_slice($dnsFixErrors, 0, 3)) : '';
                    $errNoteEn = $dnsFixErrors !== [] ? ' Warnings: ' . implode('; ', array_slice($dnsFixErrors, 0, 3)) : '';

                    Notification::make()
                        ->title(RivoLang::label("{$created} {$typeLabelDe} aus Cloudflare importiert", "{$created} {$typeLabelEn} imported from Cloudflare"))
                        ->body(RivoLang::label(
                            "VHosts & SSL-Zertifikate werden jetzt automatisch durch rivocpd eingerichtet{$dnsNoteDe}.{$fixNoteDe}{$errNoteDe}",
                            "VHosts and SSL certificates are now being provisioned automatically by rivocpd{$dnsNoteEn}.{$fixNoteEn}{$errNoteEn}"
                        ))
                        ->success()
                        ->send();
                }),
            Action::make('refresh_live_ssl')
                ->label(RivoLang::label('SSL live prüfen', 'Check Live SSL'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->action(function (): void {
                    WebDomainStatusInspector::clearLiveTlsCache();
                    Notification::make()
                        ->title(RivoLang::label('Live-SSL-Status wird aktualisiert', 'Refreshing live SSL status'))
                        ->body(RivoLang::label(
                            'Alle Websites werden jetzt aktiv über Port 443 (TLS-Handshake, Gültigkeit & Restlaufzeit) geprüft.',
                            'All websites are now actively probed over port 443 (TLS handshake, validity & remaining days).'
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
                    $cfgLabel = $nginxState === 'active' ? '✓ active (running)' : '—';
                    $cfgColor = $nginxState === 'active' ? '#10b981' : '#71717a';
                    if (PHP_OS_FAMILY !== 'Windows' && is_executable('/usr/sbin/nginx')) {
                        $testOut = (string) \rivo_shell_exec('/usr/sbin/nginx -t 2>&1');
                        if (stripos($testOut, 'syntax is ok') !== false) {
                            $cfgLabel = '✓ syntax OK';
                            $cfgColor = '#10b981';
                        } elseif (stripos($testOut, 'permission denied') === false && stripos($testOut, 'emerg') !== false) {
                            $cfgLabel = '✗ check nginx -t';
                            $cfgColor = '#ef4444';
                        }
                    }

                    $html = '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:14px;">'
                        . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">NGINX</div><div style="font-weight:700;margin-top:2px;">' . e($nginxVer ?: 'NGINX') . ' · ' . e($nginxState) . '</div></div>'
                        . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">Apache2 Backend</div><div style="font-weight:700;margin-top:2px;">' . e($apacheState) . '</div></div>'
                        . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">Active VHosts</div><div style="font-weight:700;margin-top:2px;">' . $vhosts . ' enabled</div></div>'
                        . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">Config / Runtime</div><div style="font-weight:700;margin-top:2px;color:' . $cfgColor . ';">' . e($cfgLabel) . '</div></div>'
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

    /**
     * Resolve the public IPv4 and optional IPv6 address of the target RivoCP web server
     * from `server_ip` (falling back to DNS resolution of `server.server_name`).
     *
     * @return array{ipv4: string, ipv6: string}
     */
    private static function resolveServerPublicIps(int $serverId): array
    {
        $ipv4 = '';
        $ipv6 = '';

        if (Schema::hasTable('server_ip')) {
            $rows = DB::table('server_ip')
                ->where('server_id', $serverId)
                ->orderBy('server_ip_id')
                ->get(['ip_type', 'ip_address']);

            foreach ($rows as $row) {
                $ip = trim((string) ($row->ip_address ?? ''));
                $type = strtoupper(trim((string) ($row->ip_type ?? '')));
                if ($ip === '') {
                    continue;
                }
                if ($ipv4 === '' && ($type === 'IPV4' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4))) {
                    $ipv4 = $ip;
                } elseif ($ipv6 === '' && ($type === 'IPV6' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6))) {
                    $ipv6 = $ip;
                }
            }
        }

        if ($ipv4 === '' && Schema::hasTable('server')) {
            $host = trim((string) (DB::table('server')->where('server_id', $serverId)->value('server_name') ?? ''));
            if ($host !== '') {
                $resolved = @gethostbyname($host);
                if (is_string($resolved) && $resolved !== $host && filter_var($resolved, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ipv4 = $resolved;
                }
            }
        }

        return ['ipv4' => $ipv4, 'ipv6' => $ipv6];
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

        $out = trim((string) \rivo_shell_exec('/usr/bin/systemctl is-active ' . escapeshellarg($unit) . ' 2>/dev/null'));

        return $out !== '' ? $out : 'unknown';
    }

    private static function detectNginxVersion(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return null;
        }

        foreach (['/usr/sbin/nginx', '/usr/bin/nginx'] as $bin) {
            if (is_executable($bin)) {
                $out = \rivo_shell_exec(escapeshellarg($bin) . ' -v 2>&1');
                if (is_string($out) && preg_match('/nginx\/(\d+\.\d+\.\d+)/i', $out, $m)) {
                    return 'NGINX ' . $m[1];
                }
            }
        }

        return null;
    }
}
