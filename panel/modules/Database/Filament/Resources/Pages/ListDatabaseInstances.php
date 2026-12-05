<?php

namespace RivoCP\Database\Filament\Resources\Pages;

use App\Services\DatalogService;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use RivoCP\Database\Filament\Resources\DatabaseInstanceResource;
use RivoCP\Database\Services\DatabaseEngineProvisioner;

class ListDatabaseInstances extends ListRecords
{
    protected static string $resource = DatabaseInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('mariadb_version_switcher')
                ->label(function (): string {
                    $detected = DatabaseEngineProvisioner::detectInstalledMariaDbVersion();
                    if ($detected !== null) {
                        $ver = trim(str_ireplace('MariaDB', '', $detected));

                        return RivoLang::label("MariaDB {$ver} wechseln", "Switch MariaDB {$ver}");
                    }

                    return RivoLang::label('MariaDB Version wechseln', 'Switch MariaDB Version');
                })
                ->icon(Heroicon::OutlinedArrowPathRoundedSquare)
                ->color('warning')
                ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                ->modalHeading(RivoLang::label('MariaDB Version wechseln (LTS & Standard)', 'Switch MariaDB Version (LTS & Standard)'))
                ->modalDescription(RivoLang::label(
                    'Wähle eine offiziell unterstützte MariaDB-Version. RivoCP führt das Upgrade nach Bestätigung automatisch im Hintergrund über das offizielle MariaDB-APT-Repository aus.',
                    'Choose an officially supported MariaDB release. RivoCP automatically runs the upgrade in the background via the official MariaDB APT repository.'
                ))
                ->modalSubmitActionLabel(RivoLang::label('Jetzt automatisch wechseln', 'Switch Automatically Now'))
                ->form([
                    Select::make('server_id')
                        ->label(RivoLang::label('Datenbank-Server', 'Database Server'))
                        ->options(fn (): array => app(ModuleRegistry::class)->serverOptionsForModule('database'))
                        ->default(1)
                        ->required(),
                    Select::make('version')
                        ->label(RivoLang::label('Ziel-Version (LTS & Standard)', 'Target Version (LTS & Standard)'))
                        ->options(function (): array {
                            $v = DatabaseEngineProvisioner::mariaDbVersions();

                            return [
                                RivoLang::label('LTS-Versionen (Empfohlen · Langzeit-Support)', 'LTS Releases (Recommended · Long Term Support)') => $v['lts'],
                                RivoLang::label('Standard / Rolling Releases', 'Standard / Rolling Releases') => $v['rolling'],
                            ];
                        })
                        ->default('11.8')
                        ->required(),
                    Placeholder::make('auto_info')
                        ->label(RivoLang::label('Automatische Ausführung', 'Automatic Execution'))
                        ->content(fn (): HtmlString => new HtmlString(
                            '<p class="text-xs text-gray-600 dark:text-gray-300">'
                            . e(RivoLang::label(
                                'Kein manueller Terminal-Befehl nötig: Der RivoCP-Daemon richtet das offizielle MariaDB-Repository ein, aktualisiert die Pakete, startet MariaDB neu und führt mariadb-upgrade aus. Protokoll: /var/log/rivocp/db-engine-ops.log.',
                                'No manual terminal command required: the RivoCP daemon configures the official MariaDB repository, installs the target version, restarts MariaDB, and runs mariadb-upgrade. Log: /var/log/rivocp/db-engine-ops.log.'
                            ))
                            . '</p>'
                        )),
                ])
                ->action(function (array $data): void {
                    abort_unless((bool) auth()->user()?->isAdmin(), 403);

                    $version = (string) ($data['version'] ?? '11.8');
                    $serverId = (int) ($data['server_id'] ?? 1);
                    $cmd = DatabaseEngineProvisioner::mariaDbSwitchCommand($version);

                    app(DatalogService::class)->record(
                        dbtable: 'rivo_database_engine_ops',
                        dbidx: "mariadb:{$serverId}",
                        action: 'u',
                        serverId: $serverId,
                        newData: [
                            'operation' => 'mariadb_switch_version',
                            'target_version' => $version,
                            'command' => $cmd,
                            'requested_by' => auth()->user()?->username ?? 'admin',
                        ],
                    );

                    Notification::make()
                        ->title(RivoLang::label("MariaDB {$version} Wechsel eingeplant", "MariaDB {$version} switch queued"))
                        ->body(RivoLang::label(
                            "Der Wechsel auf MariaDB {$version} wurde in die Server-Warteschlange (Server #{$serverId}) eingetragen.",
                            "Switch to MariaDB {$version} has been queued for server #{$serverId}."
                        ))
                        ->success()
                        ->send();
                }),
            Action::make('install_missing_engine')
                ->label(RivoLang::label('Engines installieren', 'Install Engines'))
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('gray')
                ->visible(fn (): bool => (bool) auth()->user()?->isAdmin() && count(DatabaseEngineProvisioner::missingEngineOptions()) > 0)
                ->modalHeading(RivoLang::label('Weitere Datenbank-Engine installieren', 'Install Additional Database Engine'))
                ->modalDescription(RivoLang::label(
                    'RivoCP installiert die gewählte Engine nach Bestätigung vollautomatisch über APT und startet den Dienst.',
                    'RivoCP automatically installs the chosen engine via APT and enables its service upon confirmation.'
                ))
                ->modalSubmitActionLabel(RivoLang::label('Jetzt automatisch installieren', 'Install Automatically Now'))
                ->form([
                    Placeholder::make('already_installed')
                        ->label(RivoLang::label('Bereits auf diesem Server installiert', 'Already installed on this server'))
                        ->content(function (): HtmlString {
                            $installed = DatabaseEngineProvisioner::installedEngineOptions();
                            $badges = collect($installed)
                                ->map(fn (string $label): string => '<span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300">' . e($label) . '</span>')
                                ->implode(' ');

                            return new HtmlString('<div class="flex flex-wrap gap-2">' . $badges . '</div>');
                        }),
                    Select::make('server_id')
                        ->label(RivoLang::label('Datenbank-Server', 'Database Server'))
                        ->options(fn (): array => app(ModuleRegistry::class)->serverOptionsForModule('database'))
                        ->default(1)
                        ->required(),
                    Select::make('engine')
                        ->label(RivoLang::label('Zusätzliche Engine installieren', 'Install Additional Engine'))
                        ->options(fn (): array => DatabaseEngineProvisioner::missingEngineOptions())
                        ->required(),
                    Placeholder::make('install_auto_info')
                        ->label(RivoLang::label('Automatische Ausführung', 'Automatic Execution'))
                        ->content(fn (): HtmlString => new HtmlString(
                            '<p class="text-xs text-gray-600 dark:text-gray-300">'
                            . e(RivoLang::label(
                                'Wird automatisch vom RivoCP-Daemon per APT installiert & aktiviert (Fortschritt unter Monitoring → Job-Warteschlange & /var/log/rivocp/db-engine-ops.log). Nach Abschluss erscheint die Engine sofort im Datenbank-Dropdown.',
                                'Automatically installed & enabled via APT by the RivoCP daemon (progress under Monitoring → Job Queue & /var/log/rivocp/db-engine-ops.log). Once installed, the engine immediately appears in the database dropdown.'
                            ))
                            . '</p>'
                        )),
                ])
                ->action(function (array $data): void {
                    abort_unless((bool) auth()->user()?->isAdmin(), 403);

                    $engine = (string) ($data['engine'] ?? '');
                    $serverId = (int) ($data['server_id'] ?? 1);
                    if (! isset(DatabaseEngineProvisioner::SUPPORTED_ENGINES[$engine])) {
                        return;
                    }

                    app(DatalogService::class)->record(
                        dbtable: 'rivo_database_engine_ops',
                        dbidx: "install:{$engine}:{$serverId}",
                        action: 'i',
                        serverId: $serverId,
                        newData: [
                            'operation' => 'install_database_engine',
                            'engine' => $engine,
                            'command' => DatabaseEngineProvisioner::installCommand($engine),
                            'requested_by' => auth()->user()?->username ?? 'admin',
                        ],
                    );

                    Notification::make()
                        ->title(RivoLang::label("Installation von {$engine} eingeplant", "{$engine} installation queued"))
                        ->body(RivoLang::label(
                            "Die APT-Installation von {$engine} wurde für Server #{$serverId} in die Warteschlange gestellt.",
                            "APT installation of {$engine} has been queued for server #{$serverId}."
                        ))
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
