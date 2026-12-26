<?php

namespace RivoCP\Database\Filament\Pages;

use App\Services\DatalogService;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use RivoCP\Database\Filament\Resources\DatabaseInstanceResource;
use RivoCP\Database\Services\DatabaseAdminAppCatalog;
use RivoCP\Database\Services\DatabaseEngineProvisioner;

class ManageDatabaseEngines extends Page
{
    protected string $view = 'filament.pages.manage-database-engines';

    protected static ?string $slug = 'database-engines';

    protected static bool $shouldRegisterNavigation = false;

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

    public function getTitle(): string
    {
        return RivoLang::label('Datenbank-Engines & Verwaltungs-Apps', 'Database Engines & Management Apps');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back_to_databases')
                ->label(RivoLang::label('Zurück zu Datenbanken', 'Back to Databases'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(DatabaseInstanceResource::getUrl('index')),
        ];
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
            table: 'rivo_server_operations',
            action: 'i',
            primaryField: 'engine',
            primaryId: $engine,
            oldRecord: [],
            newRecord: [
                'operation_type' => 'db_engine_install',
                'status' => 'pending',
                'payload_json' => json_encode([
                    'engine' => $engine,
                    'version' => $selectedVersion,
                    'requested_by' => auth()->user()?->username ?? 'admin',
                ], JSON_UNESCAPED_SLASHES),
            ],
            serverId: 1,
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
            table: 'rivo_server_operations',
            action: 'u',
            primaryField: 'engine',
            primaryId: $engine,
            oldRecord: [],
            newRecord: [
                'operation_type' => $opType,
                'status' => 'pending',
                'payload_json' => json_encode([
                    'engine' => $engine,
                    'version' => $version,
                    'requested_by' => auth()->user()?->username ?? 'admin',
                ], JSON_UNESCAPED_SLASHES),
            ],
            serverId: 1,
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

    public function installDatabaseAdminApp(string $appId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $catalog = DatabaseAdminAppCatalog::catalog();
        if (! isset($catalog[$appId])) {
            return;
        }

        app(DatalogService::class)->record(
            table: 'rivo_server_operations',
            action: 'i',
            primaryField: 'app',
            primaryId: $appId,
            oldRecord: [],
            newRecord: [
                'operation_type' => 'db_admin_app_install',
                'status' => 'pending',
                'payload_json' => json_encode([
                    'app' => $appId,
                    'requested_by' => auth()->user()?->username ?? 'admin',
                ], JSON_UNESCAPED_SLASHES),
            ],
            serverId: 1,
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
            'dbEngines' => $dbEngines,
            'dbAdminApps' => DatabaseAdminAppCatalog::listAll(),
            'mariaDbVersions' => DatabaseEngineProvisioner::mariaDbVersions(),
        ];
    }
}
