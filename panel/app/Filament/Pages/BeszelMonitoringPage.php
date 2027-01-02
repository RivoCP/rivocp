<?php

namespace App\Filament\Pages;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use App\Services\BeszelApiClient;
use App\Services\BeszelUserSyncService;
use App\Services\IntegratedServiceSso;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class BeszelMonitoringPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.beszel-monitoring';

    public ?string $ssoUrl = null;

    public bool $isConfigured = false;

    public bool $hubOnline = false;

    public string $beszelLoginEmail = '';

    public string $hubVersion = '';

    public string $hubPublicKey = '';

    // Native UI state
    public string $activeTab = 'overview';

    public string $selectedSystemId = '';

    public string $timeRange = '1h';

    public string $serviceSearch = '';

    public string $serviceFilter = 'all';

    // Fleet & Detail Data
    /** @var array<string, mixed> */
    public array $summary = [];

    /** @var list<array<string, mixed>> */
    public array $statPoints = [];

    /** @var list<float> */
    public array $latestCores = [];

    /** @var list<array<string, mixed>> */
    public array $systemdServices = [];

    /** @var list<array<string, mixed>> */
    public array $alerts = [];

    // Add-Node form
    public string $newNodeName = '';

    public string $newNodeHost = '';

    public int $newNodePort = 45876;

    // Add-Alert form
    public string $newAlertMetric = 'CPU';

    public float $newAlertValue = 85.0;

    public int $newAlertMin = 5;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::nav('monitor', 'Überwachung', 'Monitor');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Server-Monitoring', 'Server Monitoring');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Server-Monitoring', 'Server Monitoring');
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->typ === 'admin';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $svc = IntegratedService::forService('beszel');
        $user = Auth::user();
        if ($svc && $svc->enabled === 'y' && $user instanceof RivoUser) {
            try {
                $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'rivocp.local';
                $syncSvc = app(BeszelUserSyncService::class);
                $this->beszelLoginEmail = $syncSvc->emailForUser($user, $host);

                $session = $syncSvc->issueSessionPayload($svc, $user);
                if ($session !== null) {
                    $json = json_encode($session, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                    $b64 = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
                    $this->ssoUrl = rtrim((string) $svc->base_url, '/') . '/rivocp-sso.html#pb=' . $b64;
                } else {
                    $this->ssoUrl = app(IntegratedServiceSso::class)->issueBeszelSsoUrl($svc, $user, 120);
                }

                $this->isConfigured = true;
                $this->loadMonitoringData(false);
            } catch (\Throwable) {
                $this->isConfigured = false;
            }
        }
    }

    public function loadMonitoringData(bool $fresh = false): void
    {
        $user = Auth::user();
        if (! $user instanceof RivoUser || ! $this->isConfigured) {
            return;
        }

        $api = app(BeszelApiClient::class);
        $this->summary = $api->fetchSummary($fresh, $user);
        $this->hubOnline = (bool) ($this->summary['available'] ?? false);

        $systems = $this->summary['systems'] ?? [];
        if ($this->selectedSystemId === '' && ! empty($systems[0]['id'])) {
            $this->selectedSystemId = (string) $systems[0]['id'];
        }

        if ($this->hubOnline && $this->selectedSystemId !== '') {
            $stats = $api->fetchSystemStats($user, $this->selectedSystemId, $this->timeRange);
            $this->statPoints = $stats['points'];
            $this->latestCores = $stats['latest_cores'];
            $this->systemdServices = $api->fetchSystemdServices($user, $this->selectedSystemId);
            $this->alerts = $api->fetchAlerts($user, $this->selectedSystemId);
        }

        if ($this->hubOnline && $this->hubPublicKey === '') {
            $hubInfo = $api->fetchHubKey($user);
            $this->hubPublicKey = $hubInfo['key'];
            $this->hubVersion = $hubInfo['version'];
        }
    }

    public function selectSystem(string $systemId, ?string $switchTab = null): void
    {
        $this->selectedSystemId = $systemId;
        if ($switchTab !== null) {
            $this->activeTab = $switchTab;
        }
        $this->loadMonitoringData(false);
    }

    public function setTimeRange(string $range): void
    {
        if (! in_array($range, ['1h', '12h', '24h', '7d', '30d'], true)) {
            return;
        }
        $this->timeRange = $range;
        $user = Auth::user();
        if ($user instanceof RivoUser && $this->selectedSystemId !== '') {
            $stats = app(BeszelApiClient::class)->fetchSystemStats($user, $this->selectedSystemId, $this->timeRange);
            $this->statPoints = $stats['points'];
            $this->latestCores = $stats['latest_cores'];
        }
    }

    public function refreshNow(): void
    {
        $this->loadMonitoringData(true);
        Notification::make()
            ->title(RivoLang::label('Monitoring-Daten aktualisiert', 'Monitoring data refreshed'))
            ->success()
            ->send();
    }

    public function addNode(): void
    {
        abort_unless(static::canAccess(), 403);
        $user = Auth::user();
        if (! $user instanceof RivoUser) {
            return;
        }

        $name = trim($this->newNodeName);
        $host = trim($this->newNodeHost);
        if ($name === '' || $host === '') {
            Notification::make()
                ->title(RivoLang::label('Name und Host/IP erforderlich', 'Name and Host/IP required'))
                ->danger()
                ->send();

            return;
        }

        $res = app(BeszelApiClient::class)->createSystem($user, $name, $host, $this->newNodePort);
        if ($res['ok']) {
            $this->newNodeName = '';
            $this->newNodeHost = '';
            $this->newNodePort = 45876;
            $this->loadMonitoringData(true);
            Notification::make()
                ->title(RivoLang::label('Server zum Monitoring hinzugefügt', 'Server added to monitoring'))
                ->body(RivoLang::label("Installiere jetzt den Agenten auf {$host} mit dem Befehl rechts.", "Now install the agent on {$host} using the command on the right."))
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(RivoLang::label('Server konnte nicht angelegt werden', 'Failed to add server'))
                ->body((string) $res['error'])
                ->danger()
                ->send();
        }
    }

    public function removeNode(string $systemId): void
    {
        abort_unless(static::canAccess(), 403);
        $user = Auth::user();
        if (! $user instanceof RivoUser) {
            return;
        }

        if (app(BeszelApiClient::class)->deleteSystem($user, $systemId)) {
            if ($this->selectedSystemId === $systemId) {
                $this->selectedSystemId = '';
            }
            $this->loadMonitoringData(true);
            Notification::make()
                ->title(RivoLang::label('Server entfernt', 'Server removed'))
                ->success()
                ->send();
        }
    }

    public function addAlert(): void
    {
        abort_unless(static::canAccess(), 403);
        $user = Auth::user();
        if (! $user instanceof RivoUser || $this->selectedSystemId === '') {
            return;
        }

        $res = app(BeszelApiClient::class)->createAlert(
            $user,
            $this->selectedSystemId,
            $this->newAlertMetric,
            $this->newAlertValue,
            $this->newAlertMin,
        );

        if ($res['ok']) {
            $this->alerts = app(BeszelApiClient::class)->fetchAlerts($user, $this->selectedSystemId);
            Notification::make()
                ->title(RivoLang::label('Alarm-Regel gespeichert', 'Alert rule saved'))
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(RivoLang::label('Alarm konnte nicht erstellt werden', 'Failed to create alert'))
                ->body((string) $res['error'])
                ->danger()
                ->send();
        }
    }

    public function removeAlert(string $alertId): void
    {
        abort_unless(static::canAccess(), 403);
        $user = Auth::user();
        if (! $user instanceof RivoUser) {
            return;
        }

        if (app(BeszelApiClient::class)->deleteAlert($user, $alertId)) {
            $this->alerts = app(BeszelApiClient::class)->fetchAlerts($user, $this->selectedSystemId);
            Notification::make()
                ->title(RivoLang::label('Alarm-Regel gelöscht', 'Alert rule deleted'))
                ->success()
                ->send();
        }
    }

    public function syncUsers(): void
    {
        abort_unless(static::canAccess(), 403);
        $svc = IntegratedService::forService('beszel');
        if (! $svc) {
            return;
        }
        $cfg = is_array($svc->config_json) ? $svc->config_json : [];
        $res = app(BeszelUserSyncService::class)->sync(
            $svc,
            (bool) ($cfg['disable_registration'] ?? true),
            (bool) ($cfg['prune_non_rivo_users'] ?? true),
        );

        if ($res['ok']) {
            Notification::make()
                ->title(RivoLang::label('Monitoring-Nutzer synchronisiert', 'Monitoring users synchronized'))
                ->body("Neu: {$res['created']} · Aktiv: {$res['kept']} · Entfernt: {$res['removed']}")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(RivoLang::label('Synchronisation fehlgeschlagen', 'Sync failed'))
                ->body((string) $res['error'])
                ->danger()
                ->send();
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSelectedSystemProperty(): ?array
    {
        foreach (($this->summary['systems'] ?? []) as $sys) {
            if ((string) ($sys['id'] ?? '') === $this->selectedSystemId) {
                return $sys;
            }
        }

        return $this->summary['systems'][0] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getFilteredServicesProperty(): array
    {
        $needle = mb_strtolower(trim($this->serviceSearch));

        return array_values(array_filter($this->systemdServices, function (array $svc) use ($needle): bool {
            if ($this->serviceFilter === 'running' && ! ($svc['is_active'] && $svc['sub'] === 'running')) {
                return false;
            }
            if ($this->serviceFilter === 'failed' && ! $svc['is_failed']) {
                return false;
            }
            if ($needle !== '' && ! str_contains(mb_strtolower((string) $svc['name']), $needle)) {
                return false;
            }

            return true;
        }));
    }

    public function getAgentInstallCommandProperty(): string
    {
        $key = $this->hubPublicKey !== '' ? $this->hubPublicKey : '<HUB_SSH_PUBLIC_KEY>';
        $port = max(1, min(65535, $this->newNodePort));

        return "curl -sL https://raw.githubusercontent.com/henrygd/beszel/main/supplemental/scripts/install-agent.sh -o /tmp/install-agent.sh && chmod +x /tmp/install-agent.sh && /tmp/install-agent.sh -p {$port} -k \"{$key}\"";
    }

    public static function formatUptime(int $seconds): string
    {
        if ($seconds <= 0) {
            return '—';
        }
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $mins = intdiv($seconds % 3600, 60);

        if ($days > 0) {
            return "{$days}d {$hours}h";
        }
        if ($hours > 0) {
            return "{$hours}h {$mins}m";
        }

        return "{$mins}m";
    }

    public static function formatBytesPerSec(int $bps): string
    {
        if ($bps >= 1048576) {
            return number_format($bps / 1048576, 2, ',', '.') . ' MB/s';
        }
        if ($bps >= 1024) {
            return number_format($bps / 1024, 1, ',', '.') . ' KB/s';
        }

        return $bps . ' B/s';
    }

    /**
     * Build clean SVG polyline + area coordinates for native theme-aware charts.
     *
     * @param  list<array<string, mixed>>  $points
     * @return array{line: string, area: string, min: float, avg: float, max: float, current: float, start: string, mid: string, end: string}
     */
    public static function buildSeriesSvg(array $points, string $key, ?float $maxOverride = null): array
    {
        $w = 480.0;
        $h = 120.0;
        $padY = 8.0;

        if (empty($points)) {
            return [
                'line' => "0,{$h} {$w},{$h}",
                'area' => "0,{$h} {$w},{$h} {$w},{$h} 0,{$h}",
                'min' => 0.0,
                'avg' => 0.0,
                'max' => 0.0,
                'current' => 0.0,
                'start' => '',
                'mid' => '',
                'end' => '',
            ];
        }

        $vals = array_map(fn (array $p): float => (float) ($p[$key] ?? 0.0), $points);
        $minVal = min($vals);
        $maxVal = max($vals);
        $avgVal = array_sum($vals) / max(1, count($vals));
        $currentVal = $vals[count($vals) - 1];

        $scaleMax = $maxOverride ?? max(1.0, $maxVal * 1.15);
        $count = count($vals);
        $stepX = $count > 1 ? ($w / ($count - 1)) : $w;

        $coords = [];
        foreach ($vals as $i => $v) {
            $x = round($i * $stepX, 1);
            $ratio = max(0.0, min(1.0, $v / $scaleMax));
            $y = round(($h - $padY) - ($ratio * ($h - $padY * 2)), 1);
            $coords[] = "{$x},{$y}";
        }

        $line = implode(' ', $coords);
        $area = "0,{$h} {$line} {$w},{$h}";

        return [
            'line' => $line,
            'area' => $area,
            'min' => round($minVal, 2),
            'avg' => round($avgVal, 2),
            'max' => round($maxVal, 2),
            'current' => round($currentVal, 2),
            'start' => (string) ($points[0]['label'] ?? ''),
            'mid' => (string) ($points[intdiv($count, 2)]['label'] ?? ''),
            'end' => (string) ($points[$count - 1]['label'] ?? ''),
        ];
    }
}
