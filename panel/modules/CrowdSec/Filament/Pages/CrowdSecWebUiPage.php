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

class CrowdSecWebUiPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.crowdsec-web-ui';

    public bool $isConfigured = false;

    public bool $showSettings = false;

    public bool $enabled = true;

    public bool $embedInPanel = true;

    public string $deploymentMode = 'external';

    public string $baseUrl = '';

    public string $basePath = '';

    public int $localPort = 8096;

    public string $dockerImage = 'ghcr.io/goover/crowdsec-web-ui:latest';

    public string $lapiUrl = 'http://host.docker.internal:8085';

    public int $serverId = 1;

    public string $enrollmentToken = '';

    /** @var array<int, string> */
    public array $serverOptions = [];

    public ?string $connectionStatus = null;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('security');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('CrowdSec Web UI', 'CrowdSec Web UI');
    }

    public function getTitle(): string
    {
        return RivoLang::label('CrowdSec Web UI', 'CrowdSec Web UI');
    }

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->isAdmin();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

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
            $this->deploymentMode = in_array(($cfg['deployment_mode'] ?? 'external'), ['external', 'local_docker'], true)
                ? (string) $cfg['deployment_mode']
                : 'external';
            $this->localPort = max(1024, min(65535, (int) ($cfg['local_port'] ?? 8096)));
            $this->basePath = (string) ($cfg['base_path'] ?? '');
            $this->dockerImage = (string) ($cfg['docker_image'] ?? 'ghcr.io/goover/crowdsec-web-ui:latest');
            $this->lapiUrl = (string) ($cfg['lapi_url'] ?? 'http://host.docker.internal:8085');
            $this->serverId = (int) ($svc->server_id ?: $this->serverId);
            $this->isConfigured = $this->enabled && $this->baseUrl !== '';
        }

        $this->showSettings = ! $this->isConfigured;
    }

    public function toggleSettings(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->showSettings = ! $this->showSettings;
    }

    public function saveSettings(): void
    {
        abort_unless(static::canAccess(), 403);

        $url = rtrim(trim($this->baseUrl), '/');
        if ($url !== '' && ! $this->isValidHttpUrl($url)) {
            Notification::make()
                ->title(RivoLang::label('Ungültige URL', 'Invalid URL'))
                ->body(RivoLang::label(
                    'Bitte eine gültige http://- oder https://-URL angeben.',
                    'Please enter a valid http:// or https:// URL.'
                ))
                ->danger()
                ->send();

            return;
        }

        if (! $this->isAllowedDockerImage($this->dockerImage)) {
            Notification::make()
                ->title(RivoLang::label('Nicht erlaubtes Docker-Image', 'Disallowed Docker image'))
                ->body(RivoLang::label(
                    'Erlaubt sind offizielle Images unter ghcr.io/goover/crowdsec-web-ui:* oder ghcr.io/theduffman85/crowdsec-web-ui:*.',
                    'Allowed images are ghcr.io/goover/crowdsec-web-ui:* or ghcr.io/theduffman85/crowdsec-web-ui:*.'
                ))
                ->danger()
                ->send();

            return;
        }

        $port = max(1024, min(65535, (int) $this->localPort));
        $basePath = trim($this->basePath);
        if ($basePath !== '' && ! preg_match('#^/[a-zA-Z0-9_-]{1,32}$#', $basePath)) {
            Notification::make()
                ->title(RivoLang::label('Ungültiger Base-Path', 'Invalid base path'))
                ->body(RivoLang::label(
                    'Base-Path muss leer sein oder mit / beginnen (z. B. /crowdsec-ui).',
                    'Base path must be empty or start with / (e.g. /crowdsec-ui).'
                ))
                ->danger()
                ->send();

            return;
        }

        $svc = IntegratedService::forService('crowdsec_web_ui') ?? new IntegratedService();
        $svc->server_id = $this->serverId ?: 1;
        $svc->service_key = 'crowdsec_web_ui';
        $svc->base_url = $url;
        $svc->enabled = $this->enabled ? 'y' : 'n';
        $svc->embed_in_panel = $this->embedInPanel ? 'y' : 'n';
        $svc->config_json = [
            'deployment_mode' => $this->deploymentMode,
            'local_port' => $port,
            'base_path' => $basePath,
            'docker_image' => trim($this->dockerImage),
            'lapi_url' => trim($this->lapiUrl) ?: 'http://host.docker.internal:8085',
        ];
        if (trim($this->enrollmentToken) !== '') {
            $svc->setPlainSecret(trim($this->enrollmentToken));
            $this->enrollmentToken = '';
        }
        $svc->save();

        $this->localPort = $port;
        $this->basePath = $basePath;
        $this->baseUrl = $url;
        $this->isConfigured = $this->enabled && $url !== '';
        $this->showSettings = ! $this->isConfigured;

        Notification::make()
            ->title(RivoLang::label('CrowdSec Web UI gespeichert', 'CrowdSec Web UI saved'))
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
            ->body(RivoLang::label(
                "rivocpd deployt {$this->dockerImage} auf 127.0.0.1:{$port} und registriert einen LAPI-Account.",
                "rivocpd is deploying {$this->dockerImage} on 127.0.0.1:{$port} and registering a LAPI machine account."
            ))
            ->success()
            ->send();
    }

    public function uninstallLocalContainer(): void
    {
        abort_unless(static::canAccess(), 403);

        ServerOperation::query()->create([
            'server_id' => $this->serverId ?: 1,
            'operation_type' => 'crowdsec_webui_uninstall',
            'payload_json' => '{}',
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        Notification::make()
            ->title(RivoLang::label('Deinstallation eingereiht', 'Uninstall queued'))
            ->body(RivoLang::label(
                'rivocpd entfernt den Container rivocp-crowdsec-web-ui.',
                'rivocpd will remove the rivocp-crowdsec-web-ui container.'
            ))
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
                ->body(RivoLang::label(
                    'Bitte zuerst die CrowdSec Web UI URL und ein gültiges Fleet-Enrollment-Token angeben.',
                    'Please provide the CrowdSec Web UI URL and a valid fleet enrollment token first.'
                ))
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
            ], JSON_UNESCAPED_SLASHES),
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        $this->enrollmentToken = '';

        Notification::make()
            ->title(RivoLang::label('Fleet-Enrollment gestartet', 'Fleet enrollment queued'))
            ->body(RivoLang::label(
                'rivocpd meldet diesen Server an der zentralen CrowdSec Web UI an.',
                'rivocpd is enrolling this server with the central CrowdSec Web UI.'
            ))
            ->success()
            ->send();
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
