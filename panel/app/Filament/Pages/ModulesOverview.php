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

    public string $targetMariaDbVersion = '11.8';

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

        app(DatalogService::class)->record(
            dbtable: 'rivo_database_engine_ops',
            dbidx: "install:{$engine}:1",
            action: 'i',
            serverId: 1,
            newData: [
                'operation' => 'install_database_engine',
                'engine' => $engine,
                'requested_by' => auth()->user()?->username ?? 'admin',
            ],
        );

        $label = DatabaseEngineProvisioner::SUPPORTED_ENGINES[$engine];
        Notification::make()
            ->title(RivoLang::label("Installation von {$label} gestartet", "{$label} installation queued"))
            ->body(RivoLang::label(
                'Der RivoCP-Daemon installiert die Engine automatisch per APT (/var/log/rivocp/db-engine-ops.log).',
                'The RivoCP daemon is installing the engine automatically via APT (/var/log/rivocp/db-engine-ops.log).'
            ))
            ->success()
            ->send();
    }

    public function switchMariaDbVersion(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $version = trim($this->targetMariaDbVersion);
        if (! in_array($version, DatabaseEngineProvisioner::allowedMariaDbVersionKeys(), true)) {
            return;
        }

        app(DatalogService::class)->record(
            dbtable: 'rivo_database_engine_ops',
            dbidx: "mariadb:1",
            action: 'u',
            serverId: 1,
            newData: [
                'operation' => 'mariadb_switch_version',
                'target_version' => $version,
                'requested_by' => auth()->user()?->username ?? 'admin',
            ],
        );

        Notification::make()
            ->title(RivoLang::label("Wechsel auf MariaDB {$version} gestartet", "Switch to MariaDB {$version} queued"))
            ->body(RivoLang::label(
                'Der RivoCP-Daemon führt das Upgrade automatisch über das offizielle MariaDB-Repository aus (/var/log/rivocp/db-engine-ops.log).',
                'The RivoCP daemon is executing the upgrade via the official MariaDB repository (/var/log/rivocp/db-engine-ops.log).'
            ))
            ->success()
            ->send();
    }

    public function installDatabaseAdminApp(string $appId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $catalog = DatabaseAdminAppCatalog::catalog();
        if (! isset($catalog[$appId])) {
            return;
        }

        app(DatalogService::class)->record(
            dbtable: 'rivo_database_engine_ops',
            dbidx: "app:{$appId}:1",
            action: 'i',
            serverId: 1,
            newData: [
                'operation' => 'install_database_admin_app',
                'app_id' => $appId,
                'requested_by' => auth()->user()?->username ?? 'admin',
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
        $all = app(ExtensionCatalogService::class)->listAll(1);
        $categories = array_values(array_unique(array_merge(['All'], array_column($all, 'category'))));

        $filtered = $this->selectedCategory === 'All'
            ? $all
            : array_values(array_filter($all, fn (array $e) => $e['category'] === $this->selectedCategory));

        $installedEngines = DatabaseEngineProvisioner::detectInstalledEngines();
        $dbEngines = [];
        foreach (DatabaseEngineProvisioner::SUPPORTED_ENGINES as $key => $label) {
            if ($key === 'mysql' && in_array('mariadb', $installedEngines, true)) {
                continue;
            }
            $isInstalled = in_array($key, $installedEngines, true);
            $dbEngines[] = [
                'key' => $key,
                'label' => $label,
                'port' => DatabaseEngineProvisioner::defaultPort($key),
                'installed' => $isInstalled,
                'version' => $isInstalled ? DatabaseEngineProvisioner::detectInstalledVersion($key) : null,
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
