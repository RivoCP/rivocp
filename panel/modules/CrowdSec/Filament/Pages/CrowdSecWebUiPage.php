<?php

namespace RivoCP\CrowdSec\Filament\Pages;

use App\Models\IntegratedService;
use App\Models\Server;
use App\Models\ServerOperation;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use RivoCP\CrowdSec\Models\CrowdSecAllowlist;
use RivoCP\CrowdSec\Models\CrowdSecDecision;
use RivoCP\CrowdSec\Models\CrowdSecNode;
use RivoCP\CrowdSec\Services\CrowdSecAbuseIpdbService;
use RivoCP\CrowdSec\Services\CrowdSecHubCatalogService;
use RivoCP\CrowdSec\Services\CrowdSecLapiClient;
use RivoCP\CrowdSec\Services\CrowdSecMetricsService;
use RivoCP\CrowdSec\Services\CrowdSecNodeAgentClient;
use RivoCP\CrowdSec\Services\CrowdSecStatisticsService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrowdSecWebUiPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'crowdsec';

    protected string $view = 'filament.pages.crowdsec-web-ui';

    public string $workspaceTab = 'overview';

    public string $selectedInstance = 'all';

    public string $period = '24h';

    public bool $dockerAvailable = false;

    public bool $nodeAgentInstalled = false;

    public bool $lapiConnected = false;

    public string $lapiStatusText = '';

    // Multi-server & external instances registry (auto-includes all active RivoCP servers)
    /** @var array<int, array<string, mixed>> */
    public array $instances = [];

    // Compact Livewire state (kept < 35 KB even with 15,000+ LAPI decisions)
    /** @var array<int, array<string, mixed>> */
    public array $liveAlerts = [];

    /** @var array<int, array<string, mixed>> */
    public array $liveDecisions = [];

    /** @var array<string, bool> */
    public array $bannedIps = [];

    public int $activeDecisionCount = 0;

    public int $alertCount = 0;

    public int $uniqueIpCount = 0;

    public int $repeatOffenderCount = 0;

    public int $allowlistCount = 0;

    public int $nodeCount = 0;

    /** @var array<string, int> */
    public array $topScenarios = [];

    /** @var array<string, int> */
    public array $topCountries = [];

    /** @var array<string, int> */
    public array $topAsns = [];

    /** @var array<string, int> */
    public array $origins = [];

    /** @var array<int, array{label: string, count: int}> */
    public array $timeline = [];

    /** @var array<int, array<string, mixed>> */
    public array $attackPoints = [];

    /** @var array<int, array<string, mixed>> */
    public array $repeatOffenders = [];

    /** @var array<int, array{severity: string, title: string, detail: string}> */
    public array $findings = [];

    // Filters & pagination
    public string $alertSearch = '';

    public bool $alertOnlyLocal = false;

    public bool $alertOnlyActive = false;

    public int $alertPage = 1;

    public string $decisionSearch = '';

    public string $decisionOriginFilter = '';

    public string $decisionTypeFilter = '';

    public int $decisionPage = 1;

    // Alert Detail drawer
    /** @var array<string, mixed>|null */
    public ?array $selectedAlertDetail = null;

    // Allowlists
    /** @var array<int, array{id: int, cidr: string, reason: string, server_id: int}> */
    public array $allowlistEntries = [];

    public string $allowlistCidr = '';

    public string $allowlistReason = '';

    // Marketplace & Server Audit state
    public string $marketNodeId = '';

    public string $marketType = 'collections';

    public string $marketFilter = 'all';

    public string $marketSearch = '';

    public int $marketPage = 1;

    /** @var array<string, mixed>|null */
    public ?array $auditReport = null;

    /** @var array<int, array{name: string, description: string, status: string, version: string, installed: bool}> */
    public array $marketItems = [];

    public string $marketError = '';

    // Prometheus Metrics
    public string $metricsEndpoint = 'http://127.0.0.1:6060/metrics';

    /** @var array<string, mixed> */
    public array $metricsData = [];

    // Quick Manual Ban form
    public string $banScope = 'Ip';

    public string $banValue = '';

    public string $banType = 'ban';

    public string $banDuration = '24h';

    public string $banReason = 'manual/rivocp';

    public bool $banAllInstances = false;

    // IP Inspector
    public string $inspectIp = '';

    /** @var array<string, mixed>|null */
    public ?array $inspectResult = null;

    // Auto-Enrollment for external crowdsec-node-agent hosts
    public string $generatedEnrollToken = '';

    public string $generatedInstallCommand = '';

    public string $generatedEnrollExpiresAt = '';

    /** @var array<int, array<string, mixed>> */
    public array $pendingEnrollments = [];

    // Add External (Non-RivoCP) CrowdSec Server form
    public string $extName = '';

    public string $extLapiUrl = '';

    public string $extWatcherLogin = '';

    public string $extWatcherPassword = '';

    public string $extMetricsUrl = '';

    // LAPI & Optional External / Docker Web UI / Fleet Agent settings
    public bool $isConfigured = false;

    public bool $enabled = true;

    public bool $embedInPanel = true;

    public string $deploymentMode = 'external';

    public string $baseUrl = '';

    public string $basePath = '';

    public int $localPort = 8096;

    public string $dockerImage = 'ghcr.io/goover/crowdsec-web-ui:latest';

    public string $lapiUrl = 'http://127.0.0.1:8085';

    public string $lapiLogin = '';

    public string $lapiPassword = '';

    public string $ctiApiKey = '';

    public string $abuseIpdbApiKey = '';

    public bool $abuseIpdbConfigured = false;

    public bool $abuseIpdbAutoReport = false;

    public int $serverId = 1;

    public string $enrollmentToken = '';

    public int $agentPort = 8097;

    public string $agentAllowedIp = '';

    /** @var array<int, string> */
    public array $serverOptions = [];

    public ?string $connectionStatus = null;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('security');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('CrowdSec (IPS)', 'CrowdSec (IPS)');
    }

    public function getTitle(): string
    {
        return RivoLang::label('CrowdSec-Sicherheit (IPS)', 'CrowdSec Security (IPS)');
    }

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->isAdmin();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->dockerAvailable = CrowdSecLapiClient::isDockerInstalled();
        $this->nodeAgentInstalled = is_executable('/usr/local/bin/crowdsec-node-agent');

        $this->serverOptions = Server::query()
            ->where('active', 1)
            ->orderBy('server_id')
            ->pluck('server_name', 'server_id')
            ->all();

        $this->serverId = (int) (array_key_first($this->serverOptions) ?? 1);

        $svc = IntegratedService::forService('crowdsec_web_ui');
        if ($svc) {
            $cfg = is_array($svc->config_json) ? $svc->config_json : [];
            $this->enabled = $svc->enabled === 'y';
            $this->embedInPanel = $svc->embed_in_panel === 'y';
            $this->baseUrl = trim((string) $svc->base_url);
            $mode = (string) ($cfg['deployment_mode'] ?? 'external');
            $this->deploymentMode = ($mode === 'local_docker' && $this->dockerAvailable) ? 'local_docker' : 'external';
            $this->localPort = max(1024, min(65535, (int) ($cfg['local_port'] ?? 8096)));
            $this->basePath = (string) ($cfg['base_path'] ?? '');
            $this->dockerImage = (string) ($cfg['docker_image'] ?? 'ghcr.io/goover/crowdsec-web-ui:latest');
            $this->lapiUrl = (string) ($cfg['lapi_url'] ?? 'http://127.0.0.1:8085');
            $this->lapiLogin = (string) ($cfg['lapi_login'] ?? '');
            $this->metricsEndpoint = (string) ($cfg['metrics_url'] ?? 'http://127.0.0.1:6060/metrics');
            $this->abuseIpdbConfigured = ! empty($cfg['abuseipdb_api_key_enc']);
            $this->abuseIpdbAutoReport = (bool) ($cfg['abuseipdb_auto_report'] ?? false);
            $this->serverId = (int) ($svc->server_id ?: $this->serverId);
            $this->isConfigured = $this->enabled && $this->baseUrl !== '';
        }

        $this->refreshLiveData();
    }

    public function setTab(string $tab): void
    {
        abort_unless(static::canAccess(), 403);
        if (in_array($tab, ['overview', 'alerts', 'decisions', 'statistics', 'inspector', 'allowlists', 'marketplace', 'metrics', 'nodes'], true)) {
            $this->workspaceTab = $tab;
            if ($tab === 'metrics' && empty($this->metricsData)) {
                $this->refreshMetrics();
            }
            if ($tab === 'marketplace') {
                if ($this->marketNodeId === '' && ! empty($this->instances)) {
                    $localAgent = app(CrowdSecNodeAgentClient::class)->detectLocalNodeAgent();
                    $localInst = $localAgent !== null
                        ? collect($this->instances)->firstWhere('is_local', true)
                        : null;
                    $onlineAgent = collect($this->instances)->first(
                        fn (array $i): bool => ($i['mode'] ?? '') === 'node_agent' && ! empty($i['online'])
                    );
                    $this->marketNodeId = (string) ($localInst['id'] ?? $onlineAgent['id'] ?? $this->instances[0]['id']);
                }
                if (empty($this->marketItems)) {
                    $this->loadMarketplace();
                }
            }
        }
    }

    public function updatedMarketNodeId(): void
    {
        $this->auditReport = null;
        $this->marketPage = 1;
        $this->loadMarketplace();
    }

    public function updatedMarketType(): void
    {
        $this->marketPage = 1;
        $this->loadMarketplace();
    }

    public function runServerAudit(): void
    {
        abort_unless(static::canAccess(), 403);

        $agent = $this->resolveNodeAgentById($this->marketNodeId);
        if ($agent === null) {
            Notification::make()
                ->title(RivoLang::label('Server-Audit benötigt crowdsec-node-agent', 'Server Audit requires crowdsec-node-agent'))
                ->body(RivoLang::label('Wähle oben einen Node mit aktivem crowdsec-node-agent aus.', 'Select a node running crowdsec-node-agent above.'))
                ->warning()
                ->send();

            return;
        }

        $this->marketError = '';
        $res = app(CrowdSecNodeAgentClient::class)->auditDetailed($agent['url'], $agent['token']);
        if (! $res['ok'] || ! is_array($res['data'])) {
            $this->marketError = $res['error'] ?: RivoLang::label('Agent nicht erreichbar oder Token ungültig.', 'Agent unreachable or invalid token.');
            Notification::make()
                ->title(RivoLang::label('Server-Audit fehlgeschlagen', 'Server Audit failed'))
                ->body($this->marketError)
                ->danger()
                ->send();

            return;
        }

        $report = $res['data'];

        $this->auditReport = [
            'hostname' => (string) ($report['hostname'] ?? $agent['name']),
            'detected_services' => array_slice(is_array($report['detected_services'] ?? null) ? $report['detected_services'] : [], 0, 40),
            'detected_docker' => array_slice(is_array($report['detected_docker'] ?? null) ? $report['detected_docker'] : [], 0, 30),
            'listening_ports' => array_slice(is_array($report['listening_ports'] ?? null) ? $report['listening_ports'] : [], 0, 30),
            'installed_count' => (int) ($report['installed_count'] ?? 0),
            'missing_count' => (int) ($report['missing_count'] ?? 0),
            'recommendations' => array_slice(is_array($report['recommendations'] ?? null) ? $report['recommendations'] : [], 0, 40),
        ];

        Notification::make()
            ->title(RivoLang::label("Audit für {$this->auditReport['hostname']} abgeschlossen", "Audit completed for {$this->auditReport['hostname']}"))
            ->body("{$this->auditReport['installed_count']} installiert · {$this->auditReport['missing_count']} empfohlen")
            ->success()
            ->send();
    }

    public function loadMarketplace(): void
    {
        abort_unless(static::canAccess(), 403);

        $type = in_array($this->marketType, ['collections', 'scenarios', 'parsers', 'postoverflows'], true)
            ? $this->marketType
            : 'collections';

        $this->marketError = '';
        $agent = $this->resolveNodeAgentById($this->marketNodeId);
        if ($agent !== null) {
            $res = app(CrowdSecNodeAgentClient::class)->hubListDetailed($agent['url'], $agent['token'], true);
            if (! $res['ok'] || ! is_array($res['data'])) {
                $this->marketItems = [];
                $this->marketError = $res['error'] ?: RivoLang::label('Agent nicht erreichbar.', 'Agent unreachable.');

                return;
            }
            $hub = $res['data'];
            $rawList = is_array($hub[$type] ?? null) ? $hub[$type] : [];
            $items = [];
            foreach ($rawList as $it) {
                if (! is_array($it) || empty($it['name'])) {
                    continue;
                }
                $status = strtolower((string) ($it['status'] ?? ''));
                $items[] = [
                    'name' => (string) $it['name'],
                    'description' => mb_substr((string) ($it['description'] ?? ''), 0, 180),
                    'status' => $status ?: 'available',
                    'version' => (string) ($it['local_version'] ?? ($it['version'] ?? '')),
                    'installed' => str_contains($status, 'enabled') || str_contains($status, 'tainted') || str_contains($status, 'local'),
                ];
            }
            usort($items, fn (array $a, array $b): int => ($b['installed'] <=> $a['installed']) ?: strcmp($a['name'], $b['name']));
            $this->marketItems = array_slice($items, 0, 250);

            return;
        }

        // Fallback for local RivoCP node: use CrowdSecHubCatalogService
        $catalog = app(CrowdSecHubCatalogService::class)->catalog();
        $node = CrowdSecNode::query()->where('server_id', $this->serverId ?: 1)->first();
        $activeCols = $node ? array_flip($node->collectionList()) : [];
        $items = [];
        foreach ($catalog as $c) {
            $name = (string) ($c['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $installed = isset($activeCols[$name]);
            $items[] = [
                'name' => $name,
                'description' => mb_substr((string) ($c['description'] ?? ''), 0, 180),
                'status' => $installed ? 'enabled' : 'available',
                'version' => (string) ($c['version'] ?? ''),
                'installed' => $installed,
            ];
        }
        $this->marketItems = array_slice($items, 0, 250);
    }

    public function installMarketItem(string $name, ?string $overrideType = null): void
    {
        abort_unless(static::canAccess(), 403);

        $type = $overrideType ?: $this->marketType;
        if (! in_array($type, ['collections', 'scenarios', 'parsers', 'postoverflows'], true)) {
            $type = 'collections';
        }
        $name = trim($name);
        if ($name === '' || ! preg_match('#^[a-zA-Z0-9][a-zA-Z0-9._/-]{0,127}$#', $name)) {
            return;
        }

        $agent = $this->resolveNodeAgentById($this->marketNodeId);
        if ($agent !== null) {
            $res = app(CrowdSecNodeAgentClient::class)->hubInstall($agent['url'], $agent['token'], $type, $name);
            if ($res['ok']) {
                $this->loadMarketplace();
                if ($this->auditReport !== null) {
                    $this->runServerAudit();
                }
                Notification::make()
                    ->title(RivoLang::label("{$name} auf {$agent['name']} installiert", "Installed {$name} on {$agent['name']}"))
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title(RivoLang::label("Installation von {$name} fehlgeschlagen", "Failed to install {$name}"))
                    ->body($res['output'])
                    ->danger()
                    ->send();
            }

            return;
        }

        // Local RivoCP node fallback: queue via CrowdSecNode -> rivocpd
        $node = CrowdSecNode::query()->firstOrCreate(
            ['server_id' => $this->serverId ?: 1],
            ['lapi_url' => $this->lapiUrl ?: 'http://127.0.0.1:8085', 'bouncer_type' => 'nftables', 'active' => 'y']
        );
        $cols = $node->collectionList();
        if (! in_array($name, $cols, true)) {
            $cols[] = $name;
            $node->collections = implode(',', $cols);
            $node->save();
        }
        $this->loadMarketplace();
        Notification::make()->title(RivoLang::label("{$name} zur Installation eingereiht", "Queued {$name} for installation"))->success()->send();
    }

    public function removeMarketItem(string $name, ?string $overrideType = null): void
    {
        abort_unless(static::canAccess(), 403);

        $type = $overrideType ?: $this->marketType;
        if (! in_array($type, ['collections', 'scenarios', 'parsers', 'postoverflows'], true)) {
            $type = 'collections';
        }
        $name = trim($name);

        $agent = $this->resolveNodeAgentById($this->marketNodeId);
        if ($agent !== null) {
            $res = app(CrowdSecNodeAgentClient::class)->hubRemove($agent['url'], $agent['token'], $type, $name);
            if ($res['ok']) {
                $this->loadMarketplace();
                Notification::make()->title(RivoLang::label("{$name} entfernt", "Removed {$name}"))->warning()->send();
            } else {
                Notification::make()->title(RivoLang::label("Entfernen fehlgeschlagen", 'Remove failed'))->body($res['output'])->danger()->send();
            }

            return;
        }

        $node = CrowdSecNode::query()->where('server_id', $this->serverId ?: 1)->first();
        if ($node) {
            $cols = array_values(array_filter($node->collectionList(), fn (string $c): bool => $c !== $name));
            $node->collections = implode(',', $cols);
            $node->save();
            $this->loadMarketplace();
            Notification::make()->title(RivoLang::label("{$name} entfernt", "Removed {$name}"))->warning()->send();
        }
    }

    public function runHubMaintenance(string $action): void
    {
        abort_unless(static::canAccess(), 403);

        $agent = $this->resolveNodeAgentById($this->marketNodeId);
        if ($agent === null) {
            Notification::make()->title(RivoLang::label('Bitte einen Node mit crowdsec-node-agent wählen', 'Select a node with crowdsec-node-agent'))->warning()->send();

            return;
        }

        $client = app(CrowdSecNodeAgentClient::class);
        $res = match ($action) {
            'update' => $client->hubUpdate($agent['url'], $agent['token']),
            'upgrade' => $client->hubUpgrade($agent['url'], $agent['token']),
            'reload' => $client->reloadService($agent['url'], $agent['token']),
            default => ['ok' => false, 'output' => 'Unknown action'],
        };

        if ($res['ok']) {
            $this->loadMarketplace();
            Notification::make()->title(RivoLang::label("Aktion „{$action}“ auf {$agent['name']} erfolgreich", "Action \"{$action}\" succeeded on {$agent['name']}"))->success()->send();
        } else {
            Notification::make()->title(RivoLang::label("Aktion „{$action}“ fehlgeschlagen", "Action \"{$action}\" failed"))->body($res['output'])->danger()->send();
        }
    }

    /**
     * @return array{url: string, token: string, name: string}|null
     */
    private function resolveNodeAgentById(string $nodeId): ?array
    {
        $inst = collect($this->instances)->firstWhere('id', $nodeId);
        if (! is_array($inst)) {
            return null;
        }

        // Local RivoCP node: auto-detect local /etc/crowdsec-node-agent.env if installed
        if (! empty($inst['is_local'])) {
            $local = app(CrowdSecNodeAgentClient::class)->detectLocalNodeAgent();
            if ($local !== null) {
                return [
                    'url' => $local['url'],
                    'token' => $local['token'],
                    'name' => (string) ($inst['name'] ?? 'localhost'),
                ];
            }

            return null;
        }

        if (($inst['mode'] ?? '') !== 'node_agent') {
            return null;
        }
        $url = trim((string) ($inst['agent_url'] ?? ''));
        $enc = (string) ($inst['agent_token_enc'] ?? '');
        if ($url === '' || $enc === '') {
            return null;
        }

        try {
            return ['url' => $url, 'token' => (string) decrypt($enc), 'name' => (string) ($inst['name'] ?? $url)];
        } catch (\Throwable) {
            return null;
        }
    }

    public function setPeriod(string $period): void
    {
        abort_unless(static::canAccess(), 403);
        if (in_array($period, ['24h', '7d', '30d'], true)) {
            $this->period = $period;
            $this->refreshLiveData();
        }
    }

    public function updatedSelectedInstance(): void
    {
        $this->alertPage = 1;
        $this->decisionPage = 1;
        $this->selectedAlertDetail = null;
        $this->refreshLiveData();
    }

    public function refreshMetrics(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->metricsData = app(CrowdSecMetricsService::class)->scrape($this->metricsEndpoint);
    }

    public function refreshLiveData(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->allowlistEntries = CrowdSecAllowlist::query()
            ->where('active', 'y')
            ->orderByDesc('id')
            ->get()
            ->map(fn (CrowdSecAllowlist $al): array => [
                'id' => (int) $al->id,
                'cidr' => (string) $al->cidr,
                'reason' => (string) ($al->reason ?? ''),
                'server_id' => (int) $al->server_id,
            ])
            ->all();
        $this->allowlistCount = count($this->allowlistEntries);

        $client = app(CrowdSecLapiClient::class);
        $this->instances = $this->buildInstanceCatalog($client);
        $this->nodeCount = count($this->instances);
        $this->pollPendingEnrollments();

        $targetInstances = $this->selectedInstance === 'all'
            ? $this->instances
            : array_values(array_filter($this->instances, fn (array $inst): bool => $inst['id'] === $this->selectedInstance));

        $rawAlerts = [];
        $rawDecisions = [];
        $connectedCount = 0;

        foreach ($targetInstances as $inst) {
            $creds = $this->credentialsForInstance($inst, $client);
            if ($creds !== null) {
                $token = $client->getWatcherToken($creds['url'], $creds['login'], $creds['password']);
                if ($token !== null) {
                    $connectedCount++;
                    $alerts = $client->fetchLiveAlerts($creds['url'], $creds['login'], $creds['password'], [
                        'limit' => 100,
                        'since' => $this->period,
                    ]);
                    foreach ($alerts as $a) {
                        $a['_instance_id'] = $inst['id'];
                        $a['_instance_name'] = $inst['name'];
                        $rawAlerts[] = $a;
                    }
                    $decisions = $client->fetchActiveDecisionsFromWatcher($creds['url'], $creds['login'], $creds['password']);
                    foreach ($decisions as $d) {
                        $d['_instance_id'] = $inst['id'];
                        $d['_instance_name'] = $inst['name'];
                        $rawDecisions[] = $d;
                    }
                }
            } elseif (($inst['mode'] ?? '') === 'node_agent' && ! empty($inst['agent_url'])) {
                if (! empty($inst['online'])) {
                    $connectedCount++;
                }
            } elseif (! empty($inst['node_id'])) {
                $node = CrowdSecNode::query()->find((int) $inst['node_id']);
                if ($node) {
                    $decisions = $client->fetchLiveDecisions($node);
                    if (! empty($decisions)) {
                        $connectedCount++;
                        foreach ($decisions as $d) {
                            $d['_instance_id'] = $inst['id'];
                            $d['_instance_name'] = $inst['name'];
                            $rawDecisions[] = $d;
                        }
                    }
                }
            }
        }

        $this->lapiConnected = $connectedCount > 0;
        $this->lapiStatusText = $this->lapiConnected
            ? RivoLang::label(
                "{$connectedCount}/" . count($targetInstances) . ' Instanz(en) live verbunden',
                "{$connectedCount}/" . count($targetInstances) . ' instance(s) connected live'
            )
            : RivoLang::label(
                'Lokale Datenbank (LAPI unter Nodes & Fleet konfigurierbar)',
                'Local database (configure LAPI in Nodes & Fleet)'
            );

        // Merge local DB decisions at the top
        $dbDecisions = CrowdSecDecision::query()
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $mergedDecisions = [];
        $seen = [];
        foreach ($dbDecisions as $row) {
            $key = $row->value . '|' . $row->decision_type;
            $seen[$key] = true;
            $mergedDecisions[] = [
                'db_id' => $row->id,
                'value' => $row->value,
                'type' => $row->decision_type,
                'duration' => $row->duration,
                'origin' => $row->origin ?: 'rivocp',
                'scenario' => $row->reason ?: 'manual/rivocp',
                'country' => '',
                'as_name' => '',
                'instance' => $this->serverOptions[$row->server_id] ?? 'RivoCP',
            ];
        }
        foreach ($rawDecisions as $d) {
            $val = (string) ($d['value'] ?? '');
            $typ = (string) ($d['type'] ?? 'ban');
            $key = $val . '|' . $typ;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $mergedDecisions[] = [
                'db_id' => null,
                'value' => $val,
                'type' => $typ,
                'duration' => (string) ($d['duration'] ?? ''),
                'origin' => (string) ($d['origin'] ?? 'crowdsec'),
                'scenario' => (string) ($d['scenario'] ?? 'unknown'),
                'country' => strtoupper(trim((string) ($d['country'] ?? ''))),
                'as_name' => (string) ($d['as_name'] ?? ''),
                'instance' => (string) ($d['_instance_name'] ?? 'local'),
            ];
        }

        // Compute full Dashboard & Statistics analytics across ALL fetched records
        $stats = app(CrowdSecStatisticsService::class)->compute($rawAlerts, $mergedDecisions, $this->period);
        $this->activeDecisionCount = count($mergedDecisions);
        $this->alertCount = count($rawAlerts);
        $this->uniqueIpCount = (int) $stats['unique_ips'];
        $this->repeatOffenderCount = (int) $stats['repeat_offender_count'];
        $this->topScenarios = $stats['top_scenarios'];
        $this->topCountries = $stats['top_countries'];
        $this->topAsns = $stats['top_asns'];
        $this->origins = $stats['origins'];
        $this->timeline = $stats['timeline'];
        $this->attackPoints = $stats['attack_points'] ?? [];
        $this->repeatOffenders = $stats['repeat_offenders'];
        $this->findings = $stats['findings'];

        // Keep Livewire snapshot compact (< 35 KB) even with 15,000+ community decisions
        $this->liveDecisions = array_slice($mergedDecisions, 0, 200);
        $this->liveAlerts = array_map(
            fn (array $a): array => [
                'id' => (int) ($a['id'] ?? 0),
                'scenario' => (string) ($a['scenario'] ?? ''),
                'events_count' => (int) ($a['events_count'] ?? 1),
                'created_at' => (string) ($a['created_at'] ?? ''),
                'has_decision' => ! empty($a['decisions']),
                'origin' => (string) ($a['decisions'][0]['origin'] ?? 'crowdsec'),
                'instance_id' => (string) ($a['_instance_id'] ?? ''),
                'instance' => (string) ($a['_instance_name'] ?? 'local'),
                'source' => [
                    'ip' => (string) ($a['source']['ip'] ?? ''),
                    'cn' => (string) ($a['source']['cn'] ?? ''),
                    'as_name' => (string) ($a['source']['as_name'] ?? ''),
                ],
            ],
            array_slice($rawAlerts, 0, 120)
        );

        // Track which IPs shown in alerts/repeat-offenders are currently banned (tiny map for UI state)
        $allBannedSet = [];
        foreach ($mergedDecisions as $d) {
            $v = trim((string) ($d['value'] ?? ''));
            if ($v !== '') {
                $allBannedSet[$v] = true;
            }
        }
        $visibleBanned = [];
        foreach ($this->liveAlerts as $a) {
            $ip = (string) ($a['source']['ip'] ?? '');
            if ($ip !== '' && (isset($allBannedSet[$ip]) || ! empty($a['has_decision']))) {
                $visibleBanned[$ip] = true;
            }
        }
        foreach ($this->repeatOffenders as $ro) {
            $ip = (string) ($ro['ip'] ?? '');
            if ($ip !== '' && isset($allBannedSet[$ip])) {
                $visibleBanned[$ip] = true;
            }
        }
        $this->bannedIps = $visibleBanned;
    }

    public function openAlertDetail(int $alertId, string $instanceId = ''): void
    {
        abort_unless(static::canAccess(), 403);
        if ($alertId <= 0) {
            return;
        }

        $client = app(CrowdSecLapiClient::class);
        $inst = collect($this->instances)->firstWhere('id', $instanceId) ?? ($this->instances[0] ?? null);
        $creds = $inst ? $this->credentialsForInstance($inst, $client) : null;
        if ($creds === null) {
            Notification::make()
                ->title(RivoLang::label('LAPI-Watcher nicht verfügbar', 'LAPI watcher unavailable'))
                ->warning()
                ->send();

            return;
        }

        $detail = $client->fetchAlertDetail($creds['url'], $creds['login'], $creds['password'], $alertId);
        if ($detail === null) {
            Notification::make()
                ->title(RivoLang::label('Alert-Details konnten nicht geladen werden', 'Could not load alert details'))
                ->warning()
                ->send();

            return;
        }

        $this->selectedAlertDetail = [
            'id' => (int) ($detail['id'] ?? $alertId),
            'scenario' => (string) ($detail['scenario'] ?? ''),
            'message' => (string) ($detail['message'] ?? ''),
            'machine_id' => (string) ($detail['machine_id'] ?? ''),
            'events_count' => (int) ($detail['events_count'] ?? 1),
            'created_at' => (string) ($detail['created_at'] ?? ''),
            'source' => is_array($detail['source'] ?? null) ? $detail['source'] : [],
            'decisions' => array_slice(is_array($detail['decisions'] ?? null) ? $detail['decisions'] : [], 0, 10),
            'events' => array_slice(is_array($detail['events'] ?? null) ? $detail['events'] : [], 0, 10),
        ];
    }

    public function closeAlertDetail(): void
    {
        $this->selectedAlertDetail = null;
    }

    public function exportDecisionsCsv(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);
        $rows = $this->liveDecisions;

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Target', 'Type', 'Duration', 'Scenario', 'Origin', 'Country', 'Instance']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['value'] ?? '',
                    $r['type'] ?? 'ban',
                    $r['duration'] ?? '',
                    $r['scenario'] ?? '',
                    $r['origin'] ?? '',
                    $r['country'] ?? '',
                    $r['instance'] ?? '',
                ]);
            }
            fclose($out);
        }, 'crowdsec-decisions-' . gmdate('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportAlertsJson(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);
        $payload = json_encode($this->liveAlerts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '[]';

        return response()->streamDownload(function () use ($payload): void {
            echo $payload;
        }, 'crowdsec-alerts-' . gmdate('Ymd-His') . '.json', ['Content-Type' => 'application/json']);
    }

    public function addManualBan(?string $prefillIp = null, ?string $presetDuration = null): void
    {
        abort_unless(static::canAccess(), 403);

        if ($prefillIp !== null && trim($prefillIp) !== '') {
            $this->banScope = 'Ip';
            $this->banValue = trim($prefillIp);
        }
        if ($presetDuration !== null && trim($presetDuration) !== '') {
            $this->banDuration = trim($presetDuration);
        }

        $value = trim($this->banValue);
        if ($value === '') {
            Notification::make()->title(RivoLang::label('Zielwert fehlt', 'Target value required'))->warning()->send();

            return;
        }

        if ($this->banScope === 'Ip' && filter_var($value, FILTER_VALIDATE_IP) === false) {
            Notification::make()->title(RivoLang::label('Ungültige IP-Adresse', 'Invalid IP address'))->danger()->send();

            return;
        }

        $duration = trim($this->banDuration) ?: '24h';
        if (! preg_match('/^\d+[smhd]$/', $duration)) {
            Notification::make()->title(RivoLang::label('Ungültige Dauer (z. B. 4h, 24h, 7d, 3650d)', 'Invalid duration'))->danger()->send();

            return;
        }

        $type = in_array($this->banType, ['ban', 'captcha', 'throttle'], true) ? $this->banType : 'ban';
        $reason = trim($this->banReason) ?: 'manual/rivocp';

        CrowdSecDecision::query()->create([
            'server_id' => $this->serverId ?: 1,
            'scope' => $this->banScope,
            'value' => $value,
            'decision_type' => $type,
            'duration' => $duration,
            'origin' => 'rivocp',
            'reason' => $reason,
            'active' => 'y',
        ]);

        // Also push live to LAPI on selected instance (or all instances)
        $client = app(CrowdSecLapiClient::class);
        $targets = ($this->banAllInstances || $this->selectedInstance === 'all')
            ? $this->instances
            : array_values(array_filter($this->instances, fn (array $i): bool => $i['id'] === $this->selectedInstance));

        $pushed = 0;
        foreach ($targets as $inst) {
            $creds = $this->credentialsForInstance($inst, $client);
            if ($creds !== null && $client->pushManualDecision($creds['url'], $creds['login'], $creds['password'], $this->banScope, $value, $type, $duration, $reason)) {
                $pushed++;
            }
        }

        $this->banValue = '';
        $this->refreshLiveData();

        if ($this->abuseIpdbAutoReport && $this->banScope === 'Ip') {
            $abuseKey = $this->getDecryptedAbuseIpdbKey();
            if ($abuseKey !== '') {
                app(CrowdSecAbuseIpdbService::class)->report($value, $abuseKey, $reason, "Blocked by RivoCP CrowdSec ({$reason}, {$duration})");
            }
        }

        Notification::make()
            ->title(RivoLang::label("Sperre für {$value} ({$duration}) angelegt", "Ban for {$value} ({$duration}) created"))
            ->body($pushed > 0 ? RivoLang::label("Direkt auf {$pushed} LAPI-Instanz(en) aktiv.", "Pushed live to {$pushed} LAPI instance(s).") : null)
            ->success()
            ->send();
    }

    public function unbanValue(string $value, ?int $dbId = null): void
    {
        abort_unless(static::canAccess(), 403);

        $value = trim($value);
        if ($dbId !== null && $dbId > 0) {
            CrowdSecDecision::query()->whereKey($dbId)->delete();
        } elseif ($value !== '') {
            CrowdSecDecision::query()->where('value', $value)->delete();
        }

        $client = app(CrowdSecLapiClient::class);
        foreach ($this->instances as $inst) {
            $creds = $this->credentialsForInstance($inst, $client);
            if ($creds !== null) {
                $client->deleteDecisionOnLapi($creds['url'], $creds['login'], $creds['password'], $value);
            }
        }

        $this->refreshLiveData();

        Notification::make()
            ->title(RivoLang::label("Sperre für {$value} entfernt", "Ban for {$value} removed"))
            ->success()
            ->send();
    }

    public function removeDbDecision(int $dbId): void
    {
        $row = CrowdSecDecision::query()->find($dbId);
        $this->unbanValue($row ? (string) $row->value : '', $dbId);
    }

    public function addAllowlist(?string $prefillCidr = null): void
    {
        abort_unless(static::canAccess(), 403);

        if ($prefillCidr !== null && trim($prefillCidr) !== '') {
            $this->allowlistCidr = trim($prefillCidr);
        }

        $cidr = trim($this->allowlistCidr);
        if ($cidr === '' || ! preg_match('/^[0-9a-fA-F.:\/]{3,49}$/', $cidr)) {
            Notification::make()->title(RivoLang::label('Ungültige IP oder CIDR-Angabe', 'Invalid IP or CIDR entry'))->danger()->send();

            return;
        }

        $ipPart = explode('/', $cidr, 2)[0];
        if (filter_var($ipPart, FILTER_VALIDATE_IP) === false) {
            Notification::make()->title(RivoLang::label('Ungültige IP-Adresse im CIDR', 'Invalid IP address in CIDR'))->danger()->send();

            return;
        }

        CrowdSecAllowlist::query()->create([
            'server_id' => $this->serverId ?: 1,
            'cidr' => $cidr,
            'reason' => trim($this->allowlistReason) ?: 'Trusted IP',
            'active' => 'y',
        ]);

        $this->allowlistCidr = '';
        $this->allowlistReason = '';
        $this->refreshLiveData();

        Notification::make()
            ->title(RivoLang::label("Allowlist-Eintrag {$cidr} gespeichert", "Allowlist entry {$cidr} saved"))
            ->success()
            ->send();
    }

    public function removeAllowlist(int $id): void
    {
        abort_unless(static::canAccess(), 403);

        $al = CrowdSecAllowlist::query()->find($id);
        if ($al) {
            $cidr = $al->cidr;
            $al->delete();
            $this->refreshLiveData();
            Notification::make()->title(RivoLang::label("Allowlist-Eintrag {$cidr} entfernt", "Allowlist entry {$cidr} removed"))->success()->send();
        }
    }

    public function addExternalServer(): void
    {
        abort_unless(static::canAccess(), 403);

        $name = trim($this->extName);
        $url = rtrim(trim($this->extLapiUrl), '/');
        $login = trim($this->extWatcherLogin);
        $pass = trim($this->extWatcherPassword);

        if ($name === '' || ! $this->isValidHttpUrl($url) || $login === '' || $pass === '') {
            Notification::make()
                ->title(RivoLang::label('Alle Pflichtfelder ausfüllen', 'Please fill all required fields'))
                ->body(RivoLang::label('Name, LAPI-URL, Watcher-Login und Passwort werden benötigt.', 'Name, LAPI URL, Watcher login and password are required.'))
                ->warning()
                ->send();

            return;
        }

        $svc = IntegratedService::forService('crowdsec_web_ui') ?? new IntegratedService();
        $cfg = is_array($svc->config_json) ? $svc->config_json : [];
        $externals = is_array($cfg['external_servers'] ?? null) ? $cfg['external_servers'] : [];

        $normName = strtolower($name);
        $normUrl = strtolower($url);
        foreach ($this->instances as $inst) {
            if (strtolower((string) ($inst['name'] ?? '')) === $normName || rtrim(strtolower((string) ($inst['lapi_url'] ?? '')), '/') === $normUrl) {
                Notification::make()
                    ->title(RivoLang::label("Server „{$name}“ existiert bereits", "Server \"{$name}\" already exists"))
                    ->warning()
                    ->send();

                return;
            }
        }

        $externals[] = [
            'id' => 'ext-' . bin2hex(random_bytes(4)),
            'name' => $name,
            'lapi_url' => $url,
            'lapi_login' => $login,
            'lapi_password_enc' => encrypt($pass),
            'metrics_url' => trim($this->extMetricsUrl),
        ];

        $cfg['external_servers'] = $externals;
        $svc->server_id = $svc->server_id ?: ($this->serverId ?: 1);
        $svc->service_key = 'crowdsec_web_ui';
        $svc->base_url = (string) ($svc->base_url ?? '');
        $svc->enabled = $svc->enabled ?: 'y';
        $svc->embed_in_panel = $svc->embed_in_panel ?: 'y';
        $svc->config_json = $cfg;
        $svc->save();

        $this->extName = '';
        $this->extLapiUrl = '';
        $this->extWatcherLogin = '';
        $this->extWatcherPassword = '';
        $this->extMetricsUrl = '';
        $this->refreshLiveData();

        Notification::make()
            ->title(RivoLang::label("Externer CrowdSec-Server „{$name}“ hinzugefügt", "External CrowdSec server \"{$name}\" added"))
            ->success()
            ->send();
    }

    public function removeExternalServer(string $extId): void
    {
        abort_unless(static::canAccess(), 403);

        $svc = IntegratedService::forService('crowdsec_web_ui');
        if (! $svc || ! is_array($svc->config_json)) {
            return;
        }

        $cfg = $svc->config_json;
        $externals = is_array($cfg['external_servers'] ?? null) ? $cfg['external_servers'] : [];
        $cfg['external_servers'] = array_values(array_filter($externals, fn (array $e): bool => (string) ($e['id'] ?? '') !== $extId));
        $svc->config_json = $cfg;
        $svc->save();

        if ($this->selectedInstance === $extId) {
            $this->selectedInstance = 'all';
        }
        $this->refreshLiveData();

        Notification::make()->title(RivoLang::label('Externer Server entfernt', 'External server removed'))->success()->send();
    }

    public function generateEnrollmentToken(): void
    {
        abort_unless(static::canAccess(), 403);

        $plain = 'cswui_enroll_' . bin2hex(random_bytes(16));
        $expiresAt = time() + 900; // 15 minutes

        $svc = IntegratedService::forService('crowdsec_web_ui') ?? new IntegratedService();
        $cfg = is_array($svc->config_json) ? $svc->config_json : [];
        $tokens = array_values(array_filter(
            is_array($cfg['enrollment_tokens'] ?? null) ? $cfg['enrollment_tokens'] : [],
            fn (array $t): bool => (int) ($t['expires_at'] ?? 0) > time()
        ));
        $tokens[] = [
            'hash' => hash('sha256', $plain),
            'expires_at' => $expiresAt,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];
        $cfg['enrollment_tokens'] = $tokens;
        $svc->server_id = $svc->server_id ?: ($this->serverId ?: 1);
        $svc->service_key = 'crowdsec_web_ui';
        $svc->base_url = (string) ($svc->base_url ?? '');
        $svc->enabled = $svc->enabled ?: 'y';
        $svc->embed_in_panel = $svc->embed_in_panel ?: 'y';
        $svc->config_json = $cfg;
        $svc->save();

        $enrollUrl = rtrim((string) config('app.url'), '/') . '/api/v1/crowdsec';
        $allowedIp = trim($this->agentAllowedIp);
        if ($allowedIp === '') {
            $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
            if ($host !== '' && filter_var($host, FILTER_VALIDATE_IP)) {
                $allowedIp = $host;
            } elseif ($host !== '') {
                $resolved = @gethostbyname($host);
                if (is_string($resolved) && $resolved !== $host && filter_var($resolved, FILTER_VALIDATE_IP)) {
                    $allowedIp = $resolved;
                }
            }
        }
        $allowedPart = $allowedIp !== '' ? sprintf(' ALLOWED_IP="%s"', $allowedIp) : ' ALLOWED_IP="0.0.0.0/0"';

        $this->generatedEnrollToken = $plain;
        $this->generatedEnrollExpiresAt = gmdate('H:i:s', $expiresAt) . ' UTC';
        $this->generatedInstallCommand = sprintf(
            'curl -fsSL https://raw.githubusercontent.com/RivoCP/crowdsec-agent/main/install.sh | sudo ENROLL_URL="%s" ENROLL_TOKEN="%s"%s bash',
            $enrollUrl,
            $plain,
            $allowedPart
        );

        Notification::make()
            ->title(RivoLang::label('Enrollment-Token generiert (15 Min. gültig)', 'Enrollment token generated (valid 15 min)'))
            ->success()
            ->send();
    }

    public function pollPendingEnrollments(): void
    {
        if (! static::canAccess()) {
            return;
        }
        $svc = IntegratedService::forService('crowdsec_web_ui');
        $raw = ($svc && is_array($svc->config_json) && is_array($svc->config_json['pending_enrollments'] ?? null))
            ? $svc->config_json['pending_enrollments']
            : [];

        $this->pendingEnrollments = array_map(
            fn (array $p): array => [
                'id' => (string) ($p['id'] ?? ''),
                'hostname' => (string) ($p['hostname'] ?? ''),
                'agent_url' => (string) ($p['agent_url'] ?? ''),
                'remote_ip' => (string) ($p['remote_ip'] ?? ''),
                'os' => (string) ($p['os'] ?? 'linux'),
                'arch' => (string) ($p['arch'] ?? 'amd64'),
                'crowdsec_version' => (string) ($p['crowdsec_version'] ?? ''),
                'requested_at' => (string) ($p['requested_at'] ?? ''),
            ],
            $raw
        );
    }

    public function approveEnrollment(string $reqId): void
    {
        abort_unless(static::canAccess(), 403);

        $svc = IntegratedService::forService('crowdsec_web_ui');
        if (! $svc || ! is_array($svc->config_json)) {
            return;
        }

        $cfg = $svc->config_json;
        $pending = is_array($cfg['pending_enrollments'] ?? null) ? $cfg['pending_enrollments'] : [];
        $approved = null;
        $remaining = [];

        foreach ($pending as $p) {
            if ((string) ($p['id'] ?? '') === $reqId) {
                $approved = $p;
            } else {
                $remaining[] = $p;
            }
        }

        if ($approved === null) {
            return;
        }

        $normHost = strtolower(trim((string) ($approved['hostname'] ?? '')));
        $existsAsRivo = Server::query()
            ->where('active', 1)
            ->pluck('server_name')
            ->contains(fn (string $s): bool => strtolower(trim($s)) === $normHost);

        if ($existsAsRivo) {
            $cfg['pending_enrollments'] = $remaining;
            $svc->config_json = $cfg;
            $svc->save();
            $this->pollPendingEnrollments();

            Notification::make()
                ->title(RivoLang::label("„{$approved['hostname']}“ ist bereits ein RivoCP-Cluster-Server", "\"{$approved['hostname']}\" is already a RivoCP cluster node"))
                ->warning()
                ->send();

            return;
        }

        $externals = is_array($cfg['external_servers'] ?? null) ? $cfg['external_servers'] : [];
        // Replace existing external entry with same hostname/agentUrl to prevent duplicates
        $normUrl = rtrim(strtolower((string) ($approved['agent_url'] ?? '')), '/');
        $externals = array_values(array_filter(
            $externals,
            fn (array $e): bool => strtolower(trim((string) ($e['name'] ?? ''))) !== $normHost
                && rtrim(strtolower((string) ($e['agent_url'] ?? ($e['lapi_url'] ?? ''))), '/') !== $normUrl
        ));
        $externals[] = [
            'id' => 'agent-' . bin2hex(random_bytes(4)),
            'name' => (string) ($approved['hostname'] ?? 'External Node'),
            'lapi_url' => (string) ($approved['agent_url'] ?? ''),
            'agent_url' => (string) ($approved['agent_url'] ?? ''),
            'agent_token_enc' => (string) ($approved['agent_token_enc'] ?? ''),
            'mode' => 'node_agent',
            'os' => (string) ($approved['os'] ?? 'linux'),
            'arch' => (string) ($approved['arch'] ?? 'amd64'),
            'crowdsec_version' => (string) ($approved['crowdsec_version'] ?? ''),
        ];

        $cfg['pending_enrollments'] = $remaining;
        $cfg['external_servers'] = $externals;
        $svc->config_json = $cfg;
        $svc->save();

        $this->refreshLiveData();

        Notification::make()
            ->title(RivoLang::label("Node „{$approved['hostname']}“ genehmigt & verbunden", "Node \"{$approved['hostname']}\" approved & connected"))
            ->success()
            ->send();
    }

    public function rejectEnrollment(string $reqId): void
    {
        abort_unless(static::canAccess(), 403);

        $svc = IntegratedService::forService('crowdsec_web_ui');
        if (! $svc || ! is_array($svc->config_json)) {
            return;
        }

        $cfg = $svc->config_json;
        $pending = is_array($cfg['pending_enrollments'] ?? null) ? $cfg['pending_enrollments'] : [];
        $cfg['pending_enrollments'] = array_values(array_filter($pending, fn (array $p): bool => (string) ($p['id'] ?? '') !== $reqId));
        $svc->config_json = $cfg;
        $svc->save();

        $this->pollPendingEnrollments();
        Notification::make()->title(RivoLang::label('Enrollment-Anfrage abgelehnt', 'Enrollment request rejected'))->info()->send();
    }

    public function runIpInspect(?string $ip = null): void
    {
        abort_unless(static::canAccess(), 403);

        if ($ip !== null && trim($ip) !== '') {
            $this->inspectIp = trim($ip);
            $this->workspaceTab = 'inspector';
        }

        $target = trim($this->inspectIp);
        if (filter_var($target, FILTER_VALIDATE_IP) === false) {
            $this->inspectResult = null;
            Notification::make()
                ->title(RivoLang::label('Bitte eine gültige IPv4- oder IPv6-Adresse eingeben', 'Please enter a valid IPv4 or IPv6 address'))
                ->warning()
                ->send();

            return;
        }

        $client = app(CrowdSecLapiClient::class);
        $matchingDecisions = array_values(array_filter($this->liveDecisions, fn (array $d): bool => (string) ($d['value'] ?? '') === $target));
        $matchingAlerts = array_values(array_filter($this->liveAlerts, fn (array $a): bool => (string) ($a['source']['ip'] ?? '') === $target));

        foreach ($this->instances as $inst) {
            $creds = $this->credentialsForInstance($inst, $client);
            if ($creds === null) {
                continue;
            }
            $lapiDecisions = $client->fetchActiveDecisionsFromWatcher($creds['url'], $creds['login'], $creds['password'], $target);
            if (! empty($lapiDecisions)) {
                $matchingDecisions = array_slice($lapiDecisions, 0, 50);
            }
            $lapiAlerts = $client->fetchLiveAlerts($creds['url'], $creds['login'], $creds['password'], ['ip' => $target, 'limit' => 50]);
            if (! empty($lapiAlerts)) {
                $matchingAlerts = $lapiAlerts;
            }
        }

        $allowlists = CrowdSecAllowlist::query()
            ->where('active', 'y')
            ->get()
            ->filter(fn (CrowdSecAllowlist $al): bool => $al->cidr === $target || str_starts_with($al->cidr, $target . '/'))
            ->pluck('cidr')
            ->values()
            ->all();

        $cti = null;
        $abuse = null;
        $svc = IntegratedService::forService('crowdsec_web_ui');
        $cfg = ($svc && is_array($svc->config_json)) ? $svc->config_json : [];
        $ctiKey = trim((string) ($cfg['cti_api_key'] ?? ''));
        if ($ctiKey !== '') {
            $cti = $client->lookupCti($target, $ctiKey);
        }
        $abuseKey = $this->getDecryptedAbuseIpdbKey();
        if ($abuseKey !== '') {
            $abuse = app(CrowdSecAbuseIpdbService::class)->check($target, $abuseKey);
        }

        $this->inspectResult = [
            'ip' => $target,
            'decisions' => $matchingDecisions,
            'alerts' => $matchingAlerts,
            'allowlists' => $allowlists,
            'cti' => $cti,
            'abuseipdb' => $abuse,
            'checked_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    public function reportToAbuseIpdb(string $ip, string $scenario = 'manual/rivocp'): void
    {
        abort_unless(static::canAccess(), 403);

        $apiKey = $this->getDecryptedAbuseIpdbKey();
        if ($apiKey === '') {
            Notification::make()
                ->title(RivoLang::label('Kein AbuseIPDB API-Key hinterlegt', 'AbuseIPDB API key not configured'))
                ->body(RivoLang::label('Hinterlege deinen kostenlosen AbuseIPDB API v2 Key unter „Nodes & Fleet“.', 'Add your AbuseIPDB API v2 key under "Nodes & Fleet".'))
                ->warning()
                ->send();

            return;
        }

        $res = app(CrowdSecAbuseIpdbService::class)->report($ip, $apiKey, $scenario);
        if ($res['ok']) {
            Notification::make()
                ->title(RivoLang::label("IP {$ip} an AbuseIPDB gemeldet", "Reported {$ip} to AbuseIPDB"))
                ->body($res['score'] !== null ? "Abuse Confidence Score: {$res['score']}%" : null)
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(RivoLang::label('AbuseIPDB-Meldung fehlgeschlagen', 'AbuseIPDB report failed'))
                ->body((string) $res['error'])
                ->danger()
                ->send();
        }
    }

    private function getDecryptedAbuseIpdbKey(): string
    {
        $svc = IntegratedService::forService('crowdsec_web_ui');
        $enc = ($svc && is_array($svc->config_json)) ? (string) ($svc->config_json['abuseipdb_api_key_enc'] ?? '') : '';
        if ($enc === '') {
            return '';
        }

        try {
            return trim((string) decrypt($enc));
        } catch (\Throwable) {
            return '';
        }
    }

    public function saveSettings(): void
    {
        abort_unless(static::canAccess(), 403);

        $url = rtrim(trim($this->baseUrl), '/');
        if ($url !== '' && ! $this->isValidHttpUrl($url)) {
            Notification::make()->title(RivoLang::label('Ungültige URL', 'Invalid URL'))->danger()->send();

            return;
        }

        if ($this->deploymentMode === 'local_docker' && ! $this->dockerAvailable) {
            $this->deploymentMode = 'external';
            Notification::make()->title(RivoLang::label('Docker ist auf diesem Server nicht installiert', 'Docker is not installed'))->warning()->send();

            return;
        }

        if (! $this->isAllowedDockerImage($this->dockerImage)) {
            Notification::make()->title(RivoLang::label('Nicht erlaubtes Docker-Image', 'Disallowed Docker image'))->danger()->send();

            return;
        }

        $port = max(1024, min(65535, (int) $this->localPort));
        $basePath = trim($this->basePath);
        if ($basePath !== '' && ! preg_match('#^/[a-zA-Z0-9_-]{1,32}$#', $basePath)) {
            Notification::make()->title(RivoLang::label('Ungültiger Base-Path', 'Invalid base path'))->danger()->send();

            return;
        }

        $svc = IntegratedService::forService('crowdsec_web_ui') ?? new IntegratedService();
        $existingCfg = is_array($svc->config_json) ? $svc->config_json : [];

        $svc->server_id = $this->serverId ?: 1;
        $svc->service_key = 'crowdsec_web_ui';
        $svc->base_url = $url;
        $svc->enabled = $this->enabled ? 'y' : 'n';
        $svc->embed_in_panel = $this->embedInPanel ? 'y' : 'n';
        $svc->config_json = array_merge($existingCfg, [
            'deployment_mode' => $this->dockerAvailable ? $this->deploymentMode : 'external',
            'local_port' => $port,
            'base_path' => $basePath,
            'docker_image' => trim($this->dockerImage),
            'lapi_url' => trim($this->lapiUrl) ?: 'http://127.0.0.1:8085',
            'lapi_login' => trim($this->lapiLogin),
            'lapi_password_enc' => trim($this->lapiPassword) !== ''
                ? encrypt(trim($this->lapiPassword))
                : ($existingCfg['lapi_password_enc'] ?? null),
            'cti_api_key' => trim($this->ctiApiKey) !== ''
                ? trim($this->ctiApiKey)
                : ($existingCfg['cti_api_key'] ?? ''),
            'abuseipdb_api_key_enc' => trim($this->abuseIpdbApiKey) !== ''
                ? encrypt(trim($this->abuseIpdbApiKey))
                : ($existingCfg['abuseipdb_api_key_enc'] ?? null),
            'abuseipdb_auto_report' => $this->abuseIpdbAutoReport,
            'metrics_url' => trim($this->metricsEndpoint) ?: 'http://127.0.0.1:6060/metrics',
        ]);
        if (trim($this->enrollmentToken) !== '') {
            $svc->setPlainSecret(trim($this->enrollmentToken));
            $this->enrollmentToken = '';
        }
        $svc->save();

        $this->lapiPassword = '';
        $this->ctiApiKey = '';
        $this->abuseIpdbApiKey = '';
        $this->abuseIpdbConfigured = ! empty($svc->config_json['abuseipdb_api_key_enc']);
        $this->localPort = $port;
        $this->basePath = $basePath;
        $this->baseUrl = $url;
        $this->isConfigured = $this->enabled && $url !== '';
        $this->refreshLiveData();

        Notification::make()->title(RivoLang::label('CrowdSec-Einstellungen gespeichert', 'CrowdSec settings saved'))->success()->send();
    }

    public function testConnection(): void
    {
        abort_unless(static::canAccess(), 403);

        $url = rtrim(trim($this->baseUrl), '/');
        if (! $this->isValidHttpUrl($url)) {
            $this->connectionStatus = 'error';
            Notification::make()->title(RivoLang::label('Ungültige URL', 'Invalid URL'))->danger()->send();

            return;
        }

        try {
            $resp = Http::timeout(5)->withoutVerifying()->get($url . '/api/health');
            if (! $resp->successful()) {
                $resp = Http::timeout(5)->withoutVerifying()->get($url);
            }
            if ($resp->successful() || $resp->status() === 401 || $resp->status() === 302) {
                $this->connectionStatus = 'ok';
                Notification::make()->title(RivoLang::label('Verbindung erfolgreich', 'Connection successful'))->body('HTTP ' . $resp->status())->success()->send();
            } else {
                $this->connectionStatus = 'error';
                Notification::make()->title(RivoLang::label('Verbindung fehlgeschlagen', 'Connection failed'))->body('HTTP ' . $resp->status())->warning()->send();
            }
        } catch (\Throwable $e) {
            $this->connectionStatus = 'error';
            Notification::make()->title(RivoLang::label('Instanz nicht erreichbar', 'Instance unreachable'))->body($e->getMessage())->danger()->send();
        }
    }

    public function deployLocalContainer(): void
    {
        abort_unless(static::canAccess(), 403);
        if (! $this->dockerAvailable || ! $this->isAllowedDockerImage($this->dockerImage)) {
            Notification::make()->title(RivoLang::label('Docker nicht verfügbar oder Image ungültig', 'Docker unavailable or invalid image'))->danger()->send();

            return;
        }

        $port = max(1024, min(65535, (int) $this->localPort));
        ServerOperation::query()->create([
            'server_id' => $this->serverId ?: 1,
            'operation_type' => 'crowdsec_webui_install',
            'payload_json' => json_encode([
                'image' => trim($this->dockerImage),
                'port' => $port,
                'base_path' => trim($this->basePath),
                'lapi_url' => trim($this->lapiUrl) ?: 'http://host.docker.internal:8085',
            ], JSON_UNESCAPED_SLASHES),
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        Notification::make()->title(RivoLang::label('Lokales Deployment gestartet', 'Local deployment queued'))->success()->send();
    }

    public function uninstallLocalContainer(): void
    {
        abort_unless(static::canAccess(), 403);
        if (! $this->dockerAvailable) {
            return;
        }
        ServerOperation::query()->create([
            'server_id' => $this->serverId ?: 1,
            'operation_type' => 'crowdsec_webui_uninstall',
            'payload_json' => '{}',
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);
        Notification::make()->title(RivoLang::label('Deinstallation eingereiht', 'Uninstall queued'))->info()->send();
    }

    public function enrollNode(): void
    {
        abort_unless(static::canAccess(), 403);

        $url = rtrim(trim($this->baseUrl), '/');
        $svc = IntegratedService::forService('crowdsec_web_ui');
        $token = trim($this->enrollmentToken) !== '' ? trim($this->enrollmentToken) : ($svc ? $svc->getDecryptedSecret() : '');

        if (! $this->isValidHttpUrl($url) || $token === '') {
            Notification::make()->title(RivoLang::label('Hub-URL & Enrollment-Token erforderlich', 'Hub URL & enrollment token required'))->warning()->send();

            return;
        }

        ServerOperation::query()->create([
            'server_id' => $this->serverId ?: 1,
            'operation_type' => 'crowdsec_webui_enroll',
            'payload_json' => json_encode([
                'hub_url' => $url,
                'enrollment_token' => $token,
                'agent_port' => max(1024, min(65535, (int) $this->agentPort)),
                'allowed_ip' => trim($this->agentAllowedIp),
            ], JSON_UNESCAPED_SLASHES),
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        $this->enrollmentToken = '';
        Notification::make()->title(RivoLang::label('Fleet-Enrollment gestartet', 'Fleet enrollment queued'))->success()->send();
    }

    /**
     * Automatically includes all active RivoCP multi-server nodes + any externally added CrowdSec servers.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildInstanceCatalog(CrowdSecLapiClient $client): array
    {
        $list = [];
        $servers = Server::query()->where('active', 1)->orderBy('server_id')->get();
        $nodesByServer = CrowdSecNode::query()->where('active', 'y')->get()->keyBy('server_id');

        foreach ($servers as $srv) {
            $node = $nodesByServer->get($srv->server_id);
            $list[] = [
                'id' => 'rivo-' . $srv->server_id,
                'type' => 'rivocp',
                'server_id' => (int) $srv->server_id,
                'node_id' => $node ? (int) $node->id : null,
                'name' => (string) $srv->server_name,
                'lapi_url' => $node ? (string) $node->lapi_url : 'http://127.0.0.1:8085',
                'bouncer_type' => $node ? (string) $node->bouncer_type : 'nftables',
                'is_local' => ((int) $srv->server_id === 1),
            ];
        }

        // External non-RivoCP CrowdSec servers stored in config_json.external_servers
        $svc = IntegratedService::forService('crowdsec_web_ui');
        $externals = ($svc && is_array($svc->config_json) && is_array($svc->config_json['external_servers'] ?? null))
            ? $svc->config_json['external_servers']
            : [];

        foreach ($externals as $ext) {
            if (! is_array($ext) || empty($ext['id']) || empty($ext['lapi_url'])) {
                continue;
            }
            $mode = (string) ($ext['mode'] ?? (! empty($ext['agent_token_enc']) ? 'node_agent' : 'lapi'));
            $inst = [
                'id' => (string) $ext['id'],
                'type' => 'external',
                'mode' => $mode,
                'server_id' => 0,
                'node_id' => null,
                'name' => (string) ($ext['name'] ?? $ext['lapi_url']),
                'lapi_url' => (string) $ext['lapi_url'],
                'agent_url' => (string) ($ext['agent_url'] ?? $ext['lapi_url']),
                'agent_token_enc' => (string) ($ext['agent_token_enc'] ?? ''),
                'lapi_login' => (string) ($ext['lapi_login'] ?? ''),
                'lapi_password_enc' => (string) ($ext['lapi_password_enc'] ?? ''),
                'metrics_url' => (string) ($ext['metrics_url'] ?? ''),
                'bouncer_type' => $mode === 'node_agent' ? 'node-agent' : 'external',
                'crowdsec_version' => (string) ($ext['crowdsec_version'] ?? ''),
                'is_local' => false,
                'online' => false,
            ];
            $list[] = $inst;
        }

        // Probe all enrolled node_agent hosts concurrently via Http::pool() (cached 120s)
        // so unreachable/firewalled nodes never block Shift+F5 sequentially.
        $list = $this->populateNodeAgentOnlineBatch($list);

        if (empty($list)) {
            $local = $client->detectLocalWatcherCredentials();
            $list[] = [
                'id' => 'rivo-1',
                'type' => 'rivocp',
                'server_id' => 1,
                'node_id' => null,
                'name' => gethostname() ?: 'localhost',
                'lapi_url' => $local['url'] ?? 'http://127.0.0.1:8085',
                'bouncer_type' => 'nftables',
                'is_local' => true,
            ];
        }

        return $list;
    }

    /**
     * @param  array<string, mixed>  $inst
     * @return array{url: string, login: string, password: string}|null
     */
    private function credentialsForInstance(array $inst, CrowdSecLapiClient $client): ?array
    {
        if (($inst['type'] ?? '') === 'external') {
            $login = (string) ($inst['lapi_login'] ?? '');
            $enc = (string) ($inst['lapi_password_enc'] ?? '');
            if ($login !== '' && $enc !== '') {
                try {
                    return ['url' => (string) $inst['lapi_url'], 'login' => $login, 'password' => (string) decrypt($enc)];
                } catch (\Throwable) {
                    return null;
                }
            }

            return null;
        }

        // For RivoCP local/primary server, check configured watcher credentials or /etc/rivocpd/crowdsec-panel.yaml
        if (! empty($inst['is_local'])) {
            $svc = IntegratedService::forService('crowdsec_web_ui');
            if ($svc && is_array($svc->config_json)) {
                $login = trim((string) ($svc->config_json['lapi_login'] ?? ''));
                $enc = (string) ($svc->config_json['lapi_password_enc'] ?? '');
                $url = trim((string) ($svc->config_json['lapi_url'] ?? $inst['lapi_url']));
                if ($login !== '' && $enc !== '') {
                    try {
                        return ['url' => $url, 'login' => $login, 'password' => (string) decrypt($enc)];
                    } catch (\Throwable) {
                        // fall through
                    }
                }
            }

            return $client->detectLocalWatcherCredentials();
        }

        return null;
    }

    /**
     * Checks live health of all enrolled `crowdsec-node-agent` hosts concurrently via `Http::pool()`
     * (cached 120s per host, 1.0s connect / 1.5s total timeout) so firewalled nodes never add sequential latency.
     *
     * @param  array<int, array<string, mixed>>  $list
     * @return array<int, array<string, mixed>>
     */
    private function populateNodeAgentOnlineBatch(array $list): array
    {
        $toProbe = [];
        foreach ($list as $idx => $inst) {
            if (($inst['mode'] ?? '') !== 'node_agent') {
                continue;
            }
            $agentUrl = rtrim(trim((string) ($inst['agent_url'] ?? ($inst['lapi_url'] ?? ''))), '/');
            if ($agentUrl === '' || ! $this->isValidHttpUrl($agentUrl)) {
                $list[$idx]['online'] = false;

                continue;
            }

            $cacheKey = 'rivocp:crowdsec:agent_online:' . hash('sha256', $agentUrl);
            $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
            if ($cached !== null) {
                $list[$idx]['online'] = (bool) $cached;

                continue;
            }

            $token = '';
            $enc = (string) ($inst['agent_token_enc'] ?? '');
            if ($enc !== '') {
                try {
                    $token = (string) decrypt($enc);
                } catch (\Throwable) {
                    $token = '';
                }
            }

            $toProbe[$idx] = [
                'url' => $agentUrl,
                'token' => $token,
                'cacheKey' => $cacheKey,
            ];
        }

        if ($toProbe === []) {
            return $list;
        }

        try {
            $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($toProbe): void {
                foreach ($toProbe as $idx => $probe) {
                    $req = $pool->as((string) $idx)
                        ->connectTimeout(1)
                        ->timeout(1.5)
                        ->withoutVerifying()
                        ->acceptJson();

                    if ($probe['token'] !== '') {
                        $req->withToken($probe['token'])->get($probe['url'] . '/api/v1/status');
                    } else {
                        $req->get($probe['url'] . '/health');
                    }
                }
            });

            foreach ($toProbe as $idx => $probe) {
                $resp = $responses[(string) $idx] ?? null;
                $online = ($resp instanceof \Illuminate\Http\Client\Response) && $resp->successful();
                \Illuminate\Support\Facades\Cache::put($probe['cacheKey'], $online, now()->addSeconds(120));
                $list[$idx]['online'] = $online;
            }
        } catch (\Throwable) {
            foreach ($toProbe as $idx => $probe) {
                \Illuminate\Support\Facades\Cache::put($probe['cacheKey'], false, now()->addSeconds(60));
                $list[$idx]['online'] = false;
            }
        }

        return $list;
    }

    private function isValidHttpUrl(string $url): bool
    {
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    private function isAllowedDockerImage(string $image): bool
    {
        return (bool) preg_match(
            '#^ghcr\.io/(goover|theduffman85)/crowdsec-web-ui:[a-zA-Z0-9._-]{1,64}$#i',
            trim($image)
        );
    }
}
