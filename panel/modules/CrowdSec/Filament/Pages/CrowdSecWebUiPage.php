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
use RivoCP\CrowdSec\Services\CrowdSecLapiClient;

class CrowdSecWebUiPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'crowdsec';

    protected string $view = 'filament.pages.crowdsec-web-ui';

    public string $workspaceTab = 'overview';

    public bool $dockerAvailable = false;

    public bool $lapiConnected = false;

    public string $lapiStatusText = '';

    // Native dashboard data
    /** @var array<int, array<string, mixed>> */
    public array $liveAlerts = [];

    /** @var array<int, array<string, mixed>> */
    public array $liveDecisions = [];

    public int $activeDecisionCount = 0;

    public int $alertCount = 0;

    /** @var array<string, int> */
    public array $topScenarios = [];

    /** @var array<string, int> */
    public array $topCountries = [];

    public int $allowlistCount = 0;

    public int $nodeCount = 0;

    /** @var array<int, array{id: int, cidr: string, reason: string, server_id: int}> */
    public array $allowlistEntries = [];

    public string $allowlistCidr = '';

    public string $allowlistReason = '';

    public string $alertSearch = '';

    public string $decisionSearch = '';

    // Quick Manual Ban form
    public string $banScope = 'Ip';

    public string $banValue = '';

    public string $banType = 'ban';

    public string $banDuration = '24h';

    public string $banReason = 'manual/rivocp';

    // IP Inspector
    public string $inspectIp = '';

    /** @var array<string, mixed>|null */
    public ?array $inspectResult = null;

    // LAPI & Optional External / Docker Web UI settings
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

    public int $serverId = 1;

    public string $enrollmentToken = '';

    public int $agentPort = 8097;

    public string $agentAllowedIp = '';

    public bool $nodeAgentInstalled = false;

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
        return RivoLang::label('CrowdSec Security (IPS)', 'CrowdSec Security (IPS)');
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
            $this->serverId = (int) ($svc->server_id ?: $this->serverId);
            $this->isConfigured = $this->enabled && $this->baseUrl !== '';
        }

        $this->refreshLiveData();
    }

    public function setTab(string $tab): void
    {
        abort_unless(static::canAccess(), 403);
        if (in_array($tab, ['overview', 'alerts', 'decisions', 'inspector', 'allowlists', 'collections', 'external_ui'], true)) {
            $this->workspaceTab = $tab;
        }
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
        $this->nodeCount = CrowdSecNode::query()->where('active', 'y')->count();

        $client = app(CrowdSecLapiClient::class);
        $creds = $this->resolveLapiWatcherCredentials($client);

        $rawAlerts = [];
        $rawDecisions = [];
        $this->lapiConnected = false;

        if ($creds !== null) {
            $rawAlerts = $client->fetchLiveAlerts($creds['url'], $creds['login'], $creds['password'], ['limit' => 100]);
            $rawDecisions = $client->fetchActiveDecisionsFromWatcher($creds['url'], $creds['login'], $creds['password']);
            $this->lapiConnected = $client->getWatcherToken($creds['url'], $creds['login'], $creds['password']) !== null;
            $this->lapiStatusText = $this->lapiConnected
                ? RivoLang::label('LAPI verbunden (' . $creds['url'] . ')', 'LAPI connected (' . $creds['url'] . ')')
                : RivoLang::label('LAPI nicht erreichbar', 'LAPI unreachable');
        } else {
            // Fallback to bouncer API key from configured CrowdSecNode(s)
            $node = CrowdSecNode::query()->where('active', 'y')->first();
            if ($node) {
                $rawDecisions = $client->fetchLiveDecisions($node);
                $this->lapiConnected = ! empty($rawDecisions);
                $this->lapiStatusText = RivoLang::label(
                    'Bouncer-Modus (' . $node->lapi_url . ')',
                    'Bouncer mode (' . $node->lapi_url . ')'
                );
            } else {
                $this->lapiStatusText = RivoLang::label(
                    'Lokale Datenbank (LAPI-Zugang unter Einstellungen konfigurierbar)',
                    'Local database (configure LAPI credentials in Settings)'
                );
            }
        }

        // Merge local DB decisions so manual RivoCP bans always appear immediately at top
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
            ];
        }

        // Aggregate full totals & top scenarios/countries before capping Livewire payload
        $this->activeDecisionCount = count($mergedDecisions);
        $this->alertCount = count($rawAlerts);

        $scenarios = [];
        $countries = [];
        foreach ($mergedDecisions as $d) {
            $sc = (string) ($d['scenario'] ?? 'unknown');
            $scenarios[$sc] = ($scenarios[$sc] ?? 0) + 1;
            $cn = (string) ($d['country'] ?? '');
            if ($cn !== '') {
                $countries[$cn] = ($countries[$cn] ?? 0) + 1;
            }
        }
        foreach ($rawAlerts as $a) {
            $sc = (string) ($a['scenario'] ?? '');
            if ($sc !== '' && empty($mergedDecisions)) {
                $scenarios[$sc] = ($scenarios[$sc] ?? 0) + 1;
            }
            $cn = strtoupper(trim((string) ($a['source']['cn'] ?? '')));
            if ($cn !== '' && ! isset($countries[$cn])) {
                $countries[$cn] = ($countries[$cn] ?? 0) + 1;
            }
        }
        arsort($scenarios);
        arsort($countries);
        $this->topScenarios = array_slice($scenarios, 0, 6, true);
        $this->topCountries = array_slice($countries, 0, 6, true);

        // Keep Livewire snapshot compact (< 30 KB) even when LAPI has 15,000+ community decisions
        $this->liveDecisions = array_slice($mergedDecisions, 0, 150);
        $this->liveAlerts = array_map(
            fn (array $a): array => [
                'scenario' => (string) ($a['scenario'] ?? ''),
                'events_count' => (int) ($a['events_count'] ?? 1),
                'created_at' => (string) ($a['created_at'] ?? ''),
                'source' => [
                    'ip' => (string) ($a['source']['ip'] ?? ''),
                    'cn' => (string) ($a['source']['cn'] ?? ''),
                    'as_name' => (string) ($a['source']['as_name'] ?? ''),
                ],
            ],
            array_slice($rawAlerts, 0, 100)
        );
    }

    public function addManualBan(?string $prefillIp = null): void
    {
        abort_unless(static::canAccess(), 403);

        if ($prefillIp !== null && trim($prefillIp) !== '') {
            $this->banScope = 'Ip';
            $this->banValue = trim($prefillIp);
        }

        $value = trim($this->banValue);
        if ($value === '') {
            Notification::make()
                ->title(RivoLang::label('Zielwert fehlt', 'Target value required'))
                ->warning()
                ->send();

            return;
        }

        if ($this->banScope === 'Ip' && filter_var($value, FILTER_VALIDATE_IP) === false) {
            Notification::make()
                ->title(RivoLang::label('Ungültige IP-Adresse', 'Invalid IP address'))
                ->danger()
                ->send();

            return;
        }

        $duration = trim($this->banDuration) ?: '24h';
        if (! preg_match('/^\d+[smhd]$/', $duration)) {
            Notification::make()
                ->title(RivoLang::label('Ungültige Dauer (z. B. 4h, 24h, 7d, 3650d)', 'Invalid duration (e.g. 4h, 24h, 7d, 3650d)'))
                ->danger()
                ->send();

            return;
        }

        CrowdSecDecision::query()->create([
            'server_id' => $this->serverId ?: 1,
            'scope' => $this->banScope,
            'value' => $value,
            'decision_type' => in_array($this->banType, ['ban', 'captcha', 'throttle'], true) ? $this->banType : 'ban',
            'duration' => $duration,
            'origin' => 'rivocp',
            'reason' => trim($this->banReason) ?: 'manual/rivocp',
            'active' => 'y',
        ]);

        $this->banValue = '';
        $this->refreshLiveData();

        Notification::make()
            ->title(RivoLang::label("Sperre für {$value} ({$duration}) angelegt", "Ban for {$value} ({$duration}) created"))
            ->success()
            ->send();
    }

    public function removeDbDecision(int $dbId): void
    {
        abort_unless(static::canAccess(), 403);

        $row = CrowdSecDecision::query()->find($dbId);
        if ($row) {
            $val = $row->value;
            $row->delete();
            $this->refreshLiveData();

            Notification::make()
                ->title(RivoLang::label("Sperre für {$val} entfernt", "Ban for {$val} removed"))
                ->success()
                ->send();
        }
    }

    public function addAllowlist(): void
    {
        abort_unless(static::canAccess(), 403);

        $cidr = trim($this->allowlistCidr);
        if ($cidr === '' || ! preg_match('/^[0-9a-fA-F.:\/]{3,49}$/', $cidr)) {
            Notification::make()
                ->title(RivoLang::label('Ungültige IP oder CIDR-Angabe', 'Invalid IP or CIDR entry'))
                ->danger()
                ->send();

            return;
        }

        $ipPart = explode('/', $cidr, 2)[0];
        if (filter_var($ipPart, FILTER_VALIDATE_IP) === false) {
            Notification::make()
                ->title(RivoLang::label('Ungültige IP-Adresse im CIDR', 'Invalid IP address in CIDR'))
                ->danger()
                ->send();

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

            Notification::make()
                ->title(RivoLang::label("Allowlist-Eintrag {$cidr} entfernt", "Allowlist entry {$cidr} removed"))
                ->success()
                ->send();
        }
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
        $creds = $this->resolveLapiWatcherCredentials($client);

        $matchingDecisions = array_values(array_filter(
            $this->liveDecisions,
            fn (array $d): bool => (string) ($d['value'] ?? '') === $target
        ));
        $matchingAlerts = array_values(array_filter(
            $this->liveAlerts,
            fn (array $a): bool => (string) ($a['source']['ip'] ?? '') === $target
        ));

        // Query LAPI directly for this IP so all 15,000+ decisions are searched accurately
        if ($creds !== null) {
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
        $svc = IntegratedService::forService('crowdsec_web_ui');
        $cfg = ($svc && is_array($svc->config_json)) ? $svc->config_json : [];
        $ctiKey = trim((string) ($cfg['cti_api_key'] ?? ''));
        if ($ctiKey !== '') {
            $cti = app(CrowdSecLapiClient::class)->lookupCti($target, $ctiKey);
        }

        $this->inspectResult = [
            'ip' => $target,
            'decisions' => $matchingDecisions,
            'alerts' => $matchingAlerts,
            'allowlists' => $allowlists,
            'cti' => $cti,
            'checked_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    public function saveSettings(): void
    {
        abort_unless(static::canAccess(), 403);

        $url = rtrim(trim($this->baseUrl), '/');
        if ($url !== '' && ! $this->isValidHttpUrl($url)) {
            Notification::make()
                ->title(RivoLang::label('Ungültige URL', 'Invalid URL'))
                ->danger()
                ->send();

            return;
        }

        if ($this->deploymentMode === 'local_docker' && ! $this->dockerAvailable) {
            $this->deploymentMode = 'external';
            Notification::make()
                ->title(RivoLang::label('Docker ist auf diesem Server nicht installiert', 'Docker is not installed on this server'))
                ->warning()
                ->send();

            return;
        }

        if (! $this->isAllowedDockerImage($this->dockerImage)) {
            Notification::make()
                ->title(RivoLang::label('Nicht erlaubtes Docker-Image', 'Disallowed Docker image'))
                ->danger()
                ->send();

            return;
        }

        $port = max(1024, min(65535, (int) $this->localPort));
        $basePath = trim($this->basePath);
        if ($basePath !== '' && ! preg_match('#^/[a-zA-Z0-9_-]{1,32}$#', $basePath)) {
            Notification::make()
                ->title(RivoLang::label('Ungültiger Base-Path', 'Invalid base path'))
                ->danger()
                ->send();

            return;
        }

        $svc = IntegratedService::forService('crowdsec_web_ui') ?? new IntegratedService();
        $existingCfg = is_array($svc->config_json) ? $svc->config_json : [];

        $svc->server_id = $this->serverId ?: 1;
        $svc->service_key = 'crowdsec_web_ui';
        $svc->base_url = $url;
        $svc->enabled = $this->enabled ? 'y' : 'n';
        $svc->embed_in_panel = $this->embedInPanel ? 'y' : 'n';
        $svc->config_json = [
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
        ];
        if (trim($this->enrollmentToken) !== '') {
            $svc->setPlainSecret(trim($this->enrollmentToken));
            $this->enrollmentToken = '';
        }
        $svc->save();

        $this->lapiPassword = '';
        $this->ctiApiKey = '';
        $this->localPort = $port;
        $this->basePath = $basePath;
        $this->baseUrl = $url;
        $this->isConfigured = $this->enabled && $url !== '';
        $this->refreshLiveData();

        Notification::make()
            ->title(RivoLang::label('CrowdSec-Einstellungen gespeichert', 'CrowdSec settings saved'))
            ->success()
            ->send();
    }

    public function testConnection(): void
    {
        abort_unless(static::canAccess(), 403);

        $url = rtrim(trim($this->baseUrl), '/');
        if (! $this->isValidHttpUrl($url)) {
            $this->connectionStatus = 'error';
            Notification::make()
                ->title(RivoLang::label('Ungültige URL', 'Invalid URL'))
                ->danger()
                ->send();

            return;
        }

        try {
            $resp = Http::timeout(5)->withoutVerifying()->get($url . '/api/health');
            if (! $resp->successful()) {
                $resp = Http::timeout(5)->withoutVerifying()->get($url);
            }

            if ($resp->successful() || $resp->status() === 401 || $resp->status() === 302) {
                $this->connectionStatus = 'ok';
                Notification::make()
                    ->title(RivoLang::label('Verbindung erfolgreich', 'Connection successful'))
                    ->body('HTTP ' . $resp->status() . ' — ' . $url)
                    ->success()
                    ->send();
            } else {
                $this->connectionStatus = 'error';
                Notification::make()
                    ->title(RivoLang::label('Verbindung fehlgeschlagen', 'Connection failed'))
                    ->body('HTTP ' . $resp->status())
                    ->warning()
                    ->send();
            }
        } catch (\Throwable $e) {
            $this->connectionStatus = 'error';
            Notification::make()
                ->title(RivoLang::label('Instanz nicht erreichbar', 'Instance unreachable'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function deployLocalContainer(): void
    {
        abort_unless(static::canAccess(), 403);

        if (! $this->dockerAvailable) {
            Notification::make()
                ->title(RivoLang::label('Docker nicht installiert', 'Docker not installed'))
                ->body(RivoLang::label(
                    'Auf diesem Server ist keine Docker-Runtime installiert. Nutze stattdessen das native CrowdSec-Dashboard oder verbinde eine externe Instanz.',
                    'Docker runtime is not installed on this server. Use the native CrowdSec dashboard or connect an external instance instead.'
                ))
                ->danger()
                ->send();

            return;
        }

        if (! $this->isAllowedDockerImage($this->dockerImage)) {
            Notification::make()
                ->title(RivoLang::label('Nicht erlaubtes Docker-Image', 'Disallowed Docker image'))
                ->danger()
                ->send();

            return;
        }

        $port = max(1024, min(65535, (int) $this->localPort));
        $payload = [
            'image' => trim($this->dockerImage),
            'port' => $port,
            'base_path' => trim($this->basePath),
            'lapi_url' => trim($this->lapiUrl) ?: 'http://host.docker.internal:8085',
        ];

        ServerOperation::query()->create([
            'server_id' => $this->serverId ?: 1,
            'operation_type' => 'crowdsec_webui_install',
            'payload_json' => json_encode($payload, JSON_UNESCAPED_SLASHES),
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        Notification::make()
            ->title(RivoLang::label('Lokales Deployment gestartet', 'Local deployment queued'))
            ->success()
            ->send();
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

        Notification::make()
            ->title(RivoLang::label('Deinstallation eingereiht', 'Uninstall queued'))
            ->info()
            ->send();
    }

    public function enrollNode(): void
    {
        abort_unless(static::canAccess(), 403);

        $url = rtrim(trim($this->baseUrl), '/');
        $svc = IntegratedService::forService('crowdsec_web_ui');
        $token = trim($this->enrollmentToken) !== ''
            ? trim($this->enrollmentToken)
            : ($svc ? $svc->getDecryptedSecret() : '');

        if (! $this->isValidHttpUrl($url) || $token === '') {
            Notification::make()
                ->title(RivoLang::label('Hub-URL & Enrollment-Token erforderlich', 'Hub URL & enrollment token required'))
                ->warning()
                ->send();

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

        Notification::make()
            ->title(RivoLang::label('Fleet-Enrollment gestartet', 'Fleet enrollment queued'))
            ->success()
            ->send();
    }

    /**
     * @return array{url: string, login: string, password: string}|null
     */
    private function resolveLapiWatcherCredentials(CrowdSecLapiClient $client): ?array
    {
        $svc = IntegratedService::forService('crowdsec_web_ui');
        if ($svc && is_array($svc->config_json)) {
            $login = trim((string) ($svc->config_json['lapi_login'] ?? ''));
            $enc = (string) ($svc->config_json['lapi_password_enc'] ?? '');
            $url = trim((string) ($svc->config_json['lapi_url'] ?? 'http://127.0.0.1:8085'));
            if ($login !== '' && $enc !== '') {
                try {
                    return ['url' => $url, 'login' => $login, 'password' => (string) decrypt($enc)];
                } catch (\Throwable) {
                    // fall through to local file auto-detection
                }
            }
        }

        return $client->detectLocalWatcherCredentials();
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
        $image = trim($image);

        return (bool) preg_match(
            '#^ghcr\.io/(goover|theduffman85)/crowdsec-web-ui:[a-zA-Z0-9._-]{1,64}$#i',
            $image
        );
    }
}
