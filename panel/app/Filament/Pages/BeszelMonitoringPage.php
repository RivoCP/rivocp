<?php

namespace App\Filament\Pages;

use App\Models\IntegratedService;
use App\Models\RivoUser;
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

    public bool $embedEnabled = false;

    public bool $isConfigured = false;

    public string $beszelLoginEmail = '';

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::nav('monitor', 'Monitor', 'Monitor');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Beszel Monitoring', 'Beszel Monitoring');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Beszel Live-Monitoring (SSO)', 'Beszel Live Monitoring (SSO)');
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

                $this->embedEnabled = $svc->embed_in_panel === 'y';
                $this->isConfigured = true;
            } catch (\Throwable) {
                $this->isConfigured = false;
            }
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
                ->title('Beszel-Nutzer mit RivoCP synchronisiert')
                ->body("Neu: {$res['created']} • Aktiv: {$res['kept']} • Entfernt: {$res['removed']} • Registrierung gesperrt: " . ($res['registration_locked'] ? 'Ja' : 'Nein'))
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Beszel-Sync fehlgeschlagen')
                ->body((string) $res['error'])
                ->danger()
                ->send();
        }
    }
}
