<?php

namespace RivoCP\Mcp\Services;

use App\Models\DnsZone;
use App\Models\MailDomain;
use App\Models\MailUser;
use App\Models\Server;
use App\Models\SysDatalog;
use App\Models\WebDatabase;
use App\Models\WebDomain;
use App\Services\DatalogService;
use App\Services\MonitorDataService;
use App\Support\DnsModeResolver;
use Illuminate\Support\Facades\Schema;
use RivoCP\CrowdSec\Models\CrowdSecDecision;
use RivoCP\Dns\Models\DnsZoneBinding;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;
use RivoCP\Mail\Services\MailDeliverabilityAuditService;

/**
 * Registry and sandboxed executor for all RivoCP MCP tools.
 * Enforces per-tool scopes and explicit field projections (never exposes secrets or password hashes).
 */
class McpToolRegistry
{
    /**
     * @return list<array{
     *   name: string,
     *   description: string,
     *   scopes: list<string>,
     *   inputSchema: array<string, mixed>
     * }>
     */
    public function definitions(): array
    {
        return [
            [
                'name' => 'rivocp_overview',
                'description' => 'Get RivoCP server overview: live CPU, RAM, Network, Disk, Uptime telemetry, resource counts (websites, databases, mail domains, mailboxes, DNS zones, CrowdSec bans, pending jobs) and DNS mode.',
                'scopes' => ['read'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'rivocp_list_servers',
                'description' => 'List active RivoCP cluster servers and their enabled roles (web, mail, dns, db, file).',
                'scopes' => ['read', 'ops'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'rivocp_service_status',
                'description' => 'Check live status of core server daemons (nginx, apache2, postfix, dovecot, rspamd, mariadb, crowdsec, rivocpd, beszel-hub).',
                'scopes' => ['read', 'ops'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'rivocp_list_websites',
                'description' => 'List configured websites (domain, PHP version, SSL/Let\'s Encrypt status, active state, server_id).',
                'scopes' => ['read', 'web'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Optional domain substring filter.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max results (default 50, max 200).'],
                    ],
                ],
            ],
            [
                'name' => 'rivocp_list_mail_domains',
                'description' => 'List mail domains with DKIM status, selector, mailbox counts, and active state (never exposes private keys).',
                'scopes' => ['read', 'mail'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'rivocp_list_mailboxes',
                'description' => 'List mail accounts for all domains or a specific domain (email, quota, active — never exposes password hashes).',
                'scopes' => ['read', 'mail'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'domain' => ['type' => 'string', 'description' => 'Optional mail domain filter (e.g. goover.dev).'],
                    ],
                ],
            ],
            [
                'name' => 'rivocp_mail_deliverability_audit',
                'description' => 'Run the live 0-10 Mail Deliverability Audit for a mail domain: MX, SPF, cryptographic DKIM key-pair check + Rspamd map, DMARC, rDNS/HELO, Mail TLS SAN, MTA-STS, TLS-RPT, DANE/TLSA, and 8 DNSBL blacklists.',
                'scopes' => ['read', 'mail'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'domain' => ['type' => 'string', 'description' => 'Mail domain name (e.g. lechner-widmann.eu).'],
                    ],
                    'required' => ['domain'],
                ],
            ],
            [
                'name' => 'rivocp_audit_mail_dns',
                'description' => 'Inspect live Mail DNS diff (present, missing, duplicate MX/SPF/DKIM/DMARC/MTA-STS/TLS-RPT records) for a mail domain against Cloudflare or local BIND9.',
                'scopes' => ['read', 'dns', 'mail'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'domain' => ['type' => 'string', 'description' => 'Mail domain name.'],
                    ],
                    'required' => ['domain'],
                ],
            ],
            [
                'name' => 'rivocp_list_dns_zones',
                'description' => 'List DNS zones and whether each zone is synced with Cloudflare or managed locally.',
                'scopes' => ['read', 'dns'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'rivocp_list_pending_jobs',
                'description' => 'List recent sys_datalog daemon jobs (queued/applied changes for rivocpd).',
                'scopes' => ['read', 'ops'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'description' => 'Max entries (default 20, max 100).'],
                    ],
                ],
            ],
            [
                'name' => 'rivocp_create_mail_domain',
                'description' => 'Create a new mail domain in RivoCP and queue daemon provisioning via sys_datalog (requires "mail" scope).',
                'scopes' => ['mail'],
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'domain' => ['type' => 'string', 'description' => 'Domain name (e.g. example.com).'],
                        'server_id' => ['type' => 'integer', 'description' => 'Target mail server ID (default 1).'],
                    ],
                    'required' => ['domain'],
                ],
            ],
        ];
    }

    /**
     * @return array{name: string, description: string, scopes: list<string>, inputSchema: array<string, mixed>}|null
     */
    public function find(string $name): ?array
    {
        foreach ($this->definitions() as $def) {
            if ($def['name'] === $name) {
                return $def;
            }
        }

        return null;
    }

    /**
     * Execute a named tool with validated arguments.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function execute(string $name, array $args): array
    {
        return match ($name) {
            'rivocp_overview' => $this->overview(),
            'rivocp_list_servers' => $this->listServers(),
            'rivocp_service_status' => $this->serviceStatus(),
            'rivocp_list_websites' => $this->listWebsites($args),
            'rivocp_list_mail_domains' => $this->listMailDomains(),
            'rivocp_list_mailboxes' => $this->listMailboxes($args),
            'rivocp_mail_deliverability_audit' => $this->mailDeliverabilityAudit($args),
            'rivocp_audit_mail_dns' => $this->auditMailDns($args),
            'rivocp_list_dns_zones' => $this->listDnsZones(),
            'rivocp_list_pending_jobs' => $this->listPendingJobs($args),
            'rivocp_create_mail_domain' => $this->createMailDomain($args),
            default => throw new \InvalidArgumentException("Unknown MCP tool: {$name}"),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function overview(): array
    {
        $telemetry = app(MonitorDataService::class)->liveTelemetry();

        return [
            'hostname' => $telemetry['hostname'],
            'uptime' => $telemetry['uptime'],
            'dns_mode' => DnsModeResolver::isCloudflareActive() ? 'cloudflare' : 'bind9',
            'telemetry' => [
                'cpu_pct' => $telemetry['cpu']['percent'],
                'cpu_cores' => $telemetry['cpu']['cores'],
                'load' => [$telemetry['cpu']['load_1'], $telemetry['cpu']['load_5'], $telemetry['cpu']['load_15']],
                'ram_used_gb' => $telemetry['memory']['used_gb'],
                'ram_total_gb' => $telemetry['memory']['total_gb'],
                'ram_used_pct' => $telemetry['memory']['used_pct'],
                'disk_used_gb' => $telemetry['disk']['used_gb'],
                'disk_total_gb' => $telemetry['disk']['total_gb'],
                'disk_used_pct' => $telemetry['disk']['used_pct'],
                'net_interface' => $telemetry['network']['interface'],
                'net_rx_kbps' => $telemetry['network']['rx_kbps'],
                'net_tx_kbps' => $telemetry['network']['tx_kbps'],
            ],
            'counts' => [
                'servers' => Schema::hasTable('server') ? Server::query()->where('active', 1)->count() : 0,
                'websites' => Schema::hasTable('web_domain') ? WebDomain::query()->where('type', 'vhost')->count() : 0,
                'databases' => Schema::hasTable('web_database') ? WebDatabase::query()->count() : 0,
                'mail_domains' => Schema::hasTable('mail_domain') ? MailDomain::query()->where('active', 'y')->count() : 0,
                'mailboxes' => Schema::hasTable('mail_user') ? MailUser::query()->count() : 0,
                'dns_zones' => Schema::hasTable('dns_soa') ? DnsZone::query()->where('active', 'Y')->count() : 0,
                'crowdsec_bans' => Schema::hasTable('rivo_crowdsec_decisions') ? CrowdSecDecision::query()->count() : 0,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listServers(): array
    {
        if (! Schema::hasTable('server')) {
            return ['servers' => []];
        }

        $rows = Server::query()->orderBy('server_id')->get()->map(static fn (Server $s): array => [
            'server_id' => (int) $s->server_id,
            'server_name' => (string) $s->server_name,
            'active' => (bool) $s->active,
            'roles' => array_values(array_filter([
                $s->web_server ? 'web' : null,
                $s->mail_server ? 'mail' : null,
                $s->dns_server ? 'dns' : null,
                $s->db_server ? 'db' : null,
                $s->file_server ? 'ftp' : null,
            ])),
        ])->all();

        return ['servers' => $rows];
    }

    /**
     * @return array<string, mixed>
     */
    private function serviceStatus(): array
    {
        $units = ['nginx', 'apache2', 'php8.6-fpm', 'php8.5-fpm', 'mariadb', 'postfix', 'dovecot', 'rspamd', 'crowdsec', 'crowdsec-firewall-bouncer', 'rivocpd', 'beszel-hub'];
        $status = [];

        if (PHP_OS_FAMILY !== 'Windows' && is_executable('/usr/bin/systemctl')) {
            foreach ($units as $unit) {
                $out = trim((string) \rivo_shell_exec('/usr/bin/systemctl is-active ' . escapeshellarg($unit) . ' 2>/dev/null'));
                $status[$unit] = $out !== '' ? $out : 'unknown';
            }
        } else {
            $status = app(MonitorDataService::class)->servicesStatus();
        }

        return ['services' => $status];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listWebsites(array $args): array
    {
        if (! Schema::hasTable('web_domain')) {
            return ['websites' => []];
        }

        $limit = max(1, min(200, (int) ($args['limit'] ?? 50)));
        $search = trim((string) ($args['search'] ?? ''));

        $q = WebDomain::withoutGlobalScopes()->where('type', 'vhost')->orderBy('domain');
        if ($search !== '') {
            $q->where('domain', 'like', '%' . $search . '%');
        }

        $rows = $q->limit($limit)->get()->map(static fn (WebDomain $w): array => [
            'domain_id' => (int) $w->domain_id,
            'domain' => (string) $w->domain,
            'server_id' => (int) $w->server_id,
            'php' => (string) ($w->php ?? ''),
            'ssl' => ($w->ssl ?? 'n') === 'y',
            'ssl_letsencrypt' => ($w->ssl_letsencrypt ?? 'n') === 'y',
            'active' => ($w->active ?? 'n') === 'y',
        ])->all();

        return ['count' => count($rows), 'websites' => $rows];
    }

    /**
     * @return array<string, mixed>
     */
    private function listMailDomains(): array
    {
        if (! Schema::hasTable('mail_domain')) {
            return ['mail_domains' => []];
        }

        $rows = MailDomain::withoutGlobalScopes()->orderBy('domain')->get()->map(static function (MailDomain $m): array {
            $dom = strtolower(trim((string) $m->domain));

            return [
                'domain_id' => (int) $m->domain_id,
                'domain' => $dom,
                'server_id' => (int) $m->server_id,
                'dkim_enabled' => ($m->dkim ?? 'n') === 'y',
                'dkim_has_key' => trim((string) ($m->dkim_public ?? '')) !== '',
                'dkim_selector' => (string) ($m->dkim_selector ?: 'default'),
                'mailboxes' => Schema::hasTable('mail_user')
                    ? MailUser::withoutGlobalScopes()->where('email', 'like', '%@' . $dom)->count()
                    : 0,
                'active' => ($m->active ?? 'n') === 'y',
            ];
        })->all();

        return ['count' => count($rows), 'mail_domains' => $rows];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listMailboxes(array $args): array
    {
        if (! Schema::hasTable('mail_user')) {
            return ['mailboxes' => []];
        }

        $domain = strtolower(trim((string) ($args['domain'] ?? '')));
        $q = MailUser::withoutGlobalScopes()->orderBy('email');
        if ($domain !== '') {
            $q->where('email', 'like', '%@' . $domain);
        }

        $rows = $q->limit(200)->get()->map(static fn (MailUser $u): array => [
            'mailuser_id' => (int) $u->mailuser_id,
            'email' => (string) $u->email,
            'name' => (string) ($u->name ?? ''),
            'quota_mb' => round(((float) ($u->quota ?? 0)) / (1024 * 1024), 1),
            'active' => ($u->postfix ?? 'y') === 'y',
        ])->all();

        return ['count' => count($rows), 'mailboxes' => $rows];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function mailDeliverabilityAudit(array $args): array
    {
        $dom = strtolower(trim((string) ($args['domain'] ?? '')));
        $record = MailDomain::withoutGlobalScopes()->where('domain', $dom)->first();
        if (! $record) {
            throw new \InvalidArgumentException("Mail domain not found: {$dom}");
        }

        return app(MailDeliverabilityAuditService::class)->audit($record);
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function auditMailDns(array $args): array
    {
        $dom = strtolower(trim((string) ($args['domain'] ?? '')));
        $record = MailDomain::withoutGlobalScopes()->where('domain', $dom)->first();
        if (! $record) {
            throw new \InvalidArgumentException("Mail domain not found: {$dom}");
        }

        return app(AutoMailDnsProvisioner::class)->inspectMailDns($record);
    }

    /**
     * @return array<string, mixed>
     */
    private function listDnsZones(): array
    {
        if (! Schema::hasTable('dns_soa')) {
            return ['dns_zones' => []];
        }

        $bindings = Schema::hasTable('rivo_dns_zone_bindings')
            ? DnsZoneBinding::withoutGlobalScopes()->with('provider')->get()->keyBy('zone_id')
            : collect();

        $rows = DnsZone::withoutGlobalScopes()->orderBy('origin')->limit(200)->get()->map(static function (DnsZone $z) use ($bindings): array {
            $b = $bindings->get($z->id);

            return [
                'id' => (int) $z->id,
                'origin' => rtrim((string) $z->origin, '.'),
                'active' => strtoupper((string) ($z->active ?? 'Y')) === 'Y',
                'provider' => $b?->provider?->driver ?? 'local_bind9',
            ];
        })->all();

        return ['count' => count($rows), 'dns_zones' => $rows];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listPendingJobs(array $args): array
    {
        if (! Schema::hasTable('sys_datalog')) {
            return ['jobs' => []];
        }

        $limit = max(1, min(100, (int) ($args['limit'] ?? 20)));
        $rows = SysDatalog::query()->orderByDesc('datalog_id')->limit($limit)->get()->map(static fn (SysDatalog $j): array => [
            'datalog_id' => (int) $j->datalog_id,
            'server_id' => (int) $j->server_id,
            'dbtable' => (string) $j->dbtable,
            'action' => (string) $j->action,
            'status' => (string) ($j->status ?? 'pending'),
            'tstamp' => (int) ($j->tstamp ?? 0),
        ])->all();

        return ['count' => count($rows), 'jobs' => $rows];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function createMailDomain(array $args): array
    {
        $dom = strtolower(trim((string) ($args['domain'] ?? '')));
        if ($dom === '' || ! preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $dom)) {
            throw new \InvalidArgumentException("Invalid domain name: {$dom}");
        }

        if (MailDomain::withoutGlobalScopes()->where('domain', $dom)->exists()) {
            throw new \InvalidArgumentException("Mail domain already exists: {$dom}");
        }

        $serverId = max(1, (int) ($args['server_id'] ?? 1));
        $created = MailDomain::query()->create([
            'sys_userid' => 1,
            'sys_groupid' => 1,
            'sys_perm_user' => 'riud',
            'sys_perm_group' => 'riud',
            'sys_perm_other' => '',
            'server_id' => $serverId,
            'domain' => $dom,
            'active' => 'y',
            'dkim' => 'y',
            'dkim_selector' => 'default',
        ]);

        app(DatalogService::class)->record(
            table: 'mail_domain',
            action: 'i',
            primaryField: 'domain_id',
            primaryId: (int) $created->domain_id,
            oldRecord: [],
            newRecord: $created->toArray(),
            serverId: $serverId,
        );

        return [
            'created' => true,
            'domain_id' => (int) $created->domain_id,
            'domain' => $dom,
            'server_id' => $serverId,
        ];
    }
}
