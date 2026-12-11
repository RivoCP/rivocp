<?php

namespace App\Filament\Pages;

use App\Services\DatalogService;
use App\Services\ExtensionCatalogService;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use RivoCP\Database\Services\DatabaseAdminAppCatalog;
use RivoCP\Database\Services\DatabaseEngineProvisioner;

class ModulesOverview extends Page
{
    protected string $view = 'filament.pages.modules-overview';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?int $navigationSort = 10;

    public string $activeTab = 'software';

    public string $selectedCategory = 'All';

    public string $moduleSearch = '';

    public string $moduleStatusFilter = 'all';

    public string $targetMariaDbVersion = '11.8';

    /** @var array<string, string> */
    public array $targetEngineVersions = [
        'mariadb' => '11.8',
        'postgresql' => '17',
        'redis' => '8.0',
        'valkey' => '8.1',
        'mongodb' => '8.0',
        'dragonfly' => 'latest',
        'keydb' => 'distro',
    ];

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
        return RivoLang::label('App Store & Software', 'App Store & Software');
    }

    public function getTitle(): string
    {
        return RivoLang::label('App Store, Server-Software & Module', 'App Store, Server Software & Modules');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['software', 'apps', 'modules'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function setCategory(string $category): void
    {
        $this->selectedCategory = $category;
    }

    public function syncRegistry(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $items = app(ExtensionCatalogService::class)->fetchRemoteRegistry(true);

        Notification::make()
            ->title('RivoCP Registry synchronized')
            ->body('Loaded ' . count($items) . ' entries from ' . config('rivocp.registry_url'))
            ->success()
            ->send();
    }

    public function installExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'installed', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title("Extension '{$extensionId}' installed & enabled")
            ->success()
            ->send();
    }

    public function disableExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'disabled', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title("Extension '{$extensionId}' disabled")
            ->warning()
            ->send();
    }

    public function uninstallExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'uninstalled', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title("Extension '{$extensionId}' uninstalled")
            ->info()
            ->send();
    }

    public function installDatabaseEngine(string $engine): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        if (! isset(DatabaseEngineProvisioner::SUPPORTED_ENGINES[$engine])) {
            return;
        }

        $allowedVersions = DatabaseEngineProvisioner::engineVersions()[$engine] ?? [];
        $selectedVersion = trim((string) ($this->targetEngineVersions[$engine] ?? DatabaseEngineProvisioner::defaultVersionFor($engine)));
        if ($allowedVersions !== [] && ! array_key_exists($selectedVersion, $allowedVersions)) {
            $selectedVersion = DatabaseEngineProvisioner::defaultVersionFor($engine);
        }

        app(DatalogService::class)->record(
            dbtable: 'rivo_server_operations',
            dbidx: "install:{$engine}:1",
            action: 'i',
            serverId: 1,
            newData: [
                'operation_type' => 'db_engine_install',
                'status' => 'pending',
                'payload_json' => json_encode([
                    'engine' => $engine,
                    'version' => $selectedVersion,
                    'requested_by' => auth()->user()?->username ?? 'admin',
                ], JSON_UNESCAPED_SLASHES),
            ],
        );

        $label = DatabaseEngineProvisioner::SUPPORTED_ENGINES[$engine];
        $verSuffix = ($selectedVersion !== '' && $selectedVersion !== 'distro' && $selectedVersion !== 'latest')
            ? " ({$selectedVersion})"
            : '';
        Notification::make()
            ->title(RivoLang::label("Installation von {$label}{$verSuffix} gestartet", "{$label}{$verSuffix} installation queued"))
            ->body(RivoLang::label(
                'Der RivoCP-Daemon installiert die gewählte Version automatisch über APT.',
                'The RivoCP daemon is installing the selected version automatically via APT.'
            ))
            ->success()
            ->send();
    }

    public function switchEngineVersion(string $engine): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        if (! isset(DatabaseEngineProvisioner::SUPPORTED_ENGINES[$engine])) {
            return;
        }

        $allowedVersions = DatabaseEngineProvisioner::engineVersions()[$engine] ?? [];
        $version = trim((string) ($this->targetEngineVersions[$engine] ?? ''));
        if ($version === '' || ! array_key_exists($version, $allowedVersions)) {
            return;
        }

        $opType = $engine === 'mariadb' ? 'mariadb_switch_version' : 'db_engine_install';
        app(DatalogService::class)->record(
            dbtable: 'rivo_server_operations',
            dbidx: "{$engine}:version:1",
            action: 'u',
            serverId: 1,
            newData: [
                'operation_type' => $opType,
                'status' => 'pending',
                'payload_json' => json_encode([
                    'engine' => $engine,
                    'version' => $version,
                    'requested_by' => auth()->user()?->username ?? 'admin',
                ], JSON_UNESCAPED_SLASHES),
            ],
        );

        $label = DatabaseEngineProvisioner::SUPPORTED_ENGINES[$engine];
        Notification::make()
            ->title(RivoLang::label("Wechsel auf {$label} {$version} gestartet", "Switch to {$label} {$version} queued"))
            ->body(RivoLang::label(
                'Der RivoCP-Daemon führt das Versions-Upgrade automatisch über das offizielle Paket-Repository aus.',
                'The RivoCP daemon is executing the version switch via the official package repository.'
            ))
            ->success()
            ->send();
    }

    public function switchMariaDbVersion(): void
    {
        $this->targetEngineVersions['mariadb'] = $this->targetMariaDbVersion;
        $this->switchEngineVersion('mariadb');
    }

    public function installDatabaseAdminApp(string $appId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $catalog = DatabaseAdminAppCatalog::catalog();
        if (! isset($catalog[$appId])) {
            return;
        }

        app(DatalogService::class)->record(
            dbtable: 'rivo_server_operations',
            dbidx: "app:{$appId}:1",
            action: 'i',
            serverId: 1,
            newData: [
                'operation_type' => 'db_admin_app_install',
                'status' => 'pending',
                'payload_json' => json_encode([
                    'app' => $appId,
                    'requested_by' => auth()->user()?->username ?? 'admin',
                ], JSON_UNESCAPED_SLASHES),
            ],
        );

        $name = $catalog[$appId]['name'];
        Notification::make()
            ->title(RivoLang::label("Installation von {$name} gestartet", "{$name} installation queued"))
            ->body(RivoLang::label(
                "Der RivoCP-Daemon installiert {$name} automatisch. Nach Abschluss erscheint der Schnellzugriff direkt unter Datenbanken.",
                "The RivoCP daemon is installing {$name} automatically. Once complete, its shortcut appears directly under Databases."
            ))
            ->success()
            ->send();
    }

    protected function getViewData(): array
    {
        // Exclude entries that already have dedicated management cards in Tab 1 (DB Engines) or Tab 2 (DB Web UIs)
        $tabManagedIds = ['phpmyadmin', 'addon-valkey'];
        $all = array_values(array_filter(
            app(ExtensionCatalogService::class)->listAll(1),
            static fn (array $e): bool => ! in_array($e['id'] ?? '', $tabManagedIds, true)
        ));
        $categories = array_values(array_unique(array_merge(['All'], array_column($all, 'category'))));

        $search = mb_strtolower(trim($this->moduleSearch));
        $filtered = array_values(array_filter($all, function (array $e) use ($search): bool {
            if ($this->selectedCategory !== 'All' && ($e['category'] ?? '') !== $this->selectedCategory) {
                return false;
            }
            if ($this->moduleStatusFilter === 'active' && empty($e['enabled'])) {
                return false;
            }
            if ($this->moduleStatusFilter === 'available' && ! empty($e['enabled'])) {
                return false;
            }
            if ($search !== '') {
                $haystack = mb_strtolower(($e['name'] ?? '').' '.($e['summary'] ?? '').' '.($e['category'] ?? '').' '.($e['id'] ?? ''));
                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }

            return true;
        }));

        $installedEngines = DatabaseEngineProvisioner::detectInstalledEngines();
        $allVersions = DatabaseEngineProvisioner::engineVersions();
        $dbEngines = [];
        foreach (DatabaseEngineProvisioner::SUPPORTED_ENGINES as $key => $label) {
            if ($key === 'mysql' && in_array('mariadb', $installedEngines, true)) {
                continue;
            }
            $isInstalled = in_array($key, $installedEngines, true);
            $dbEngines[] = [
                'key' => $key,
                'label' => $label,
                'subtitle' => DatabaseEngineProvisioner::engineSubtitle($key),
                'installed' => $isInstalled,
                'version' => $isInstalled ? DatabaseEngineProvisioner::detectInstalledVersion($key) : null,
                'versions' => $allVersions[$key] ?? [],
            ];
        }

        return [
            'activeTab' => $this->activeTab,
            'extensions' => $filtered,
            'categories' => $categories,
            'selectedCategory' => $this->selectedCategory,
            'dbEngines' => $dbEngines,
            'dbAdminApps' => DatabaseAdminAppCatalog::listAll(),
            'mariaDbVersion' => DatabaseEngineProvisioner::detectInstalledMariaDbVersion(),
            'mariaDbVersions' => DatabaseEngineProvisioner::mariaDbVersions(),
        ];
    }
}
