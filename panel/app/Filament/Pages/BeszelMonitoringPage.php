<?php

namespace App\Filament\Pages;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use App\Services\IntegratedServiceSso;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class BeszelMonitoringPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.beszel-monitoring';

    public ?string $ssoUrl = null;

    public bool $embedEnabled = false;

    public bool $isConfigured = false;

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
                $this->ssoUrl = app(IntegratedServiceSso::class)->issueBeszelSsoUrl($svc, $user, 120);
                $this->embedEnabled = $svc->embed_in_panel === 'y';
                $this->isConfigured = true;
            } catch (\Throwable) {
                $this->isConfigured = false;
            }
        }
    }
}
