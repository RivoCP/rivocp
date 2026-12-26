<?php

namespace App\Filament\Pages;

use App\Services\OnboardingStatusService;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Support\CloudflareTokenLinkGenerator;
use RivoCP\Web\Services\PhpVersionAutoConfigService;

class OnboardingWizardPage extends Page
{
    protected string $view = 'filament.pages.onboarding-wizard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?string $slug = 'onboarding';

    protected static ?int $navigationSort = 0;

    protected static bool $shouldRegisterNavigation = false;

    public int $step = 1;

    // Step 1: Cloudflare DNS + Token Generator
    public string $cfProviderName = 'Cloudflare Production';

    public string $cfApiToken = '';

    public string $cfAccountId = '';

    public bool $cfDefaultProxied = false;

    public string $cfTokenName = 'RivoCP DNS';

    public string $cfZoneScope = 'all';

    /** @var list<string> */
    public array $cfPermissions = ['zone_read', 'dns_edit'];

    /** @var array<string, mixed>|null */
    public ?array $cfInspection = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Ersteinrichtung (Onboarding)', 'Setup Wizard (Onboarding)');
    }

    public function getTitle(): string
    {
        return RivoLang::label('RivoCP Ersteinrichtung (Onboarding)', 'RivoCP Initial Setup (Onboarding)');
    }

    public function mount(): void
    {
        $this->cfPermissions = CloudflareTokenLinkGenerator::defaultSelection();

        if ($existing = $this->savedCloudflareProvider) {
            $this->cfProviderName = (string) ($existing->name ?: 'Cloudflare Production');
            $this->cfAccountId = (string) ($existing->account_id ?? '');
            $this->cfDefaultProxied = strtolower((string) ($existing->default_proxied ?? 'n')) === 'y';
        }
    }

    public function getSavedCloudflareProviderProperty(): ?DnsProvider
    {
        if (! Schema::hasTable('rivo_dns_providers')) {
            return null;
        }

        return DnsProvider::query()
            ->where('driver', 'cloudflare')
            ->where('active', 'y')
            ->whereNotNull('api_token_enc')
            ->where('api_token_enc', '!=', '')
            ->orderByDesc('id')
            ->first();
    }

    public function inspectSavedCloudflareToken(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $provider = $this->savedCloudflareProvider;
        if (! $provider) {
            $this->cfInspection = null;

            return;
        }

        $driver = app(CloudflareDnsDriver::class);
        $verify = $driver->verify($provider);
        $zones = $verify['ok'] ? $driver->listRemoteZones($provider) : [];

        $autoImported = 0;
        if ($verify['ok']) {
            try {
                $importRes = $driver->importManagedZones($provider, 1);
                $autoImported = (int) ($importRes['zones_imported'] ?? 0);
            } catch (\Throwable) {
                // Non-fatal: manual import remains available under DNS Providers
            }
        }

        $this->cfInspection = [
            'ok' => (bool) ($verify['ok'] ?? false),
            'message' => (string) ($verify['message'] ?? ''),
            'zone_count' => count($zones),
            'zones' => array_slice(array_map(static fn (array $z): array => [
                'name' => $z['name'],
                'status' => $z['status'],
            ], $zones), 0, 12),
            'checked_at' => now()->format('H:i:s'),
        ];

        Notification::make()
            ->title($this->cfInspection['ok']
                ? RivoLang::label('Cloudflare-Token geprüft', 'Cloudflare token verified')
                : RivoLang::label('Token-Prüfung fehlgeschlagen', 'Token verification failed'))
            ->body($this->cfInspection['ok']
                ? RivoLang::label(
                    "{$this->cfInspection['zone_count']} Cloudflare-Zone(n) mit diesem Token erreichbar.",
                    "{$this->cfInspection['zone_count']} Cloudflare zone(s) accessible with this token."
                )
                : $this->cfInspection['message'])
            ->status($this->cfInspection['ok'] ? 'success' : 'warning')
            ->send();
    }

    public function setStep(int $step): void
    {
        $this->step = max(1, min(4, $step));
    }

    public function getCloudflareDeepLinkProperty(): string
    {
        return CloudflareTokenLinkGenerator::buildUrl(
            $this->cfPermissions,
            $this->cfTokenName,
            $this->cfAccountId !== '' ? $this->cfAccountId : '*',
            $this->cfZoneScope
        );
    }

    public function getSummaryProperty(): array
    {
        return app(OnboardingStatusService::class)->summary();
    }

    public function saveCloudflareProvider(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $token = trim($this->cfApiToken);
        if ($token === '') {
            Notification::make()
                ->title(RivoLang::label('API-Token fehlt', 'API Token missing'))
                ->body(RivoLang::label('Bitte füge zuerst dein Cloudflare-API-Token ein.', 'Please paste your Cloudflare API token first.'))
                ->warning()
                ->send();

            return;
        }

        if (! Schema::hasTable('rivo_dns_providers')) {
            Notification::make()
                ->title('rivo_dns_providers table missing')
                ->danger()
                ->send();

            return;
        }

        $provider = DnsProvider::query()->firstOrNew([
            'driver' => 'cloudflare',
            'name' => trim($this->cfProviderName) ?: 'Cloudflare Production',
        ]);
        $provider->account_id = trim($this->cfAccountId) !== '' ? trim($this->cfAccountId) : null;
        $provider->default_proxied = $this->cfDefaultProxied ? 'y' : 'n';
        $provider->active = 'y';
        $provider->setPlainToken($token);
        $provider->save();

        $this->cfApiToken = '';

        $driver = app(CloudflareDnsDriver::class);
        $verify = $driver->verify($provider);
        $zones = $verify['ok'] ? $driver->listRemoteZones($provider) : [];

        $autoImported = 0;
        if ($verify['ok']) {
            try {
                $importRes = $driver->importManagedZones($provider, 1);
                $autoImported = (int) ($importRes['zones_imported'] ?? 0);
            } catch (\Throwable) {
                // Non-fatal: manual import remains available under DNS Providers
            }
        }

        $this->cfInspection = [
            'ok' => (bool) ($verify['ok'] ?? false),
            'message' => (string) ($verify['message'] ?? ''),
            'zone_count' => count($zones),
            'zones' => array_slice(array_map(static fn (array $z): array => [
                'name' => $z['name'],
                'status' => $z['status'],
            ], $zones), 0, 12),
            'checked_at' => now()->format('H:i:s'),
        ];

        Notification::make()
            ->title($verify['ok']
                ? RivoLang::label('Cloudflare gespeichert & verifiziert', 'Cloudflare saved & verified')
                : RivoLang::label('Cloudflare gespeichert (Verifizierung fehlgeschlagen)', 'Cloudflare saved (verification failed)'))
            ->body($verify['ok']
                ? $verify['message'] . ' — ' . count($zones) . ' ' . RivoLang::label('Zone(n) gefunden', 'zone(s) accessible')
                : $verify['message'])
            ->status($verify['ok'] ? 'success' : 'warning')
            ->send();
    }

    public function detectPhpVersions(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $result = app(PhpVersionAutoConfigService::class)->autoDetectAndSync(1);
        $created = is_array($result['created'] ?? null) ? count($result['created']) : (int) ($result['created'] ?? 0);
        $updated = is_array($result['updated'] ?? null) ? count($result['updated']) : (int) ($result['updated'] ?? 0);
        $count = $created + $updated;

        Notification::make()
            ->title(RivoLang::label('PHP-FPM Erkennung abgeschlossen', 'PHP-FPM Discovery Complete'))
            ->body(RivoLang::label(
                "{$count} PHP-Version(en) erkannt bzw. aktualisiert.",
                "{$count} PHP version(s) discovered or updated."
            ))
            ->success()
            ->send();
    }

    public function completeOnboarding(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(OnboardingStatusService::class)->markCompleted(auth()->user()?->username);

        Notification::make()
            ->title(RivoLang::label('Ersteinrichtung abgeschlossen', 'Onboarding complete'))
            ->body(RivoLang::label('Du kannst den Assistenten jederzeit unter System → Ersteinrichtung erneut öffnen.', 'You can re-open the wizard anytime under System → Setup Wizard.'))
            ->success()
            ->send();

        $this->redirect('/admin');
    }

    public function resetOnboarding(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(OnboardingStatusService::class)->reset();

        Notification::make()
            ->title(RivoLang::label('Onboarding-Banner wieder aktiviert', 'Onboarding banner re-enabled'))
            ->info()
            ->send();
    }
}
