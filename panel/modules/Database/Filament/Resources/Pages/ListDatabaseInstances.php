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
                ->modalHeading(RivoLang::label('MariaDB Version Switcher (LTS & Standard)', 'MariaDB Version Switcher (LTS & Standard)'))
                ->modalDescription(RivoLang::label(
                    'Wähle eine offiziell unterstützte MariaDB-Version (LTS für Produktion empfohlen, oder Standard/Rolling). Der Wechsel wird über das offizielle MariaDB-APT-Repository eingeplant.',
                    'Choose an officially supported MariaDB release (LTS recommended for production, or Standard/Rolling). The switch is queued via the official MariaDB APT repository.'
                ))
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
                        ->live()
                        ->required(),
                    Placeholder::make('command_preview')
                        ->label(RivoLang::label('Offizieller APT-Upgrade-Befehl (Vorschau)', 'Official APT Upgrade Command (Preview)'))
                        ->content(function (Get $get): HtmlString {
                            $ver = (string) ($get('version') ?: '11.8');
                            $cmd = e(DatabaseEngineProvisioner::mariaDbSwitchCommand($ver));

                            return new HtmlString(
                                '<div class="rounded-lg bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-white/10 p-3 font-mono text-xs break-all text-gray-700 dark:text-gray-200">'
                                . $cmd
                                . '</div>'
                            );
                        }),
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
                    'Installiere zusätzliche Engines (PostgreSQL, Valkey, Redis, Dragonfly, KeyDB, MongoDB) direkt per APT auf deinem Datenbank-Server.',
                    'Install additional engines (PostgreSQL, Valkey, Redis, Dragonfly, KeyDB, MongoDB) via official APT repositories.'
                ))
                ->form([
                    Select::make('server_id')
                        ->label(RivoLang::label('Datenbank-Server', 'Database Server'))
                        ->options(fn (): array => app(ModuleRegistry::class)->serverOptionsForModule('database'))
                        ->default(1)
                        ->required(),
                    Select::make('engine')
                        ->label(RivoLang::label('Noch nicht installierte Engine', 'Not-yet-installed Engine'))
                        ->options(fn (): array => DatabaseEngineProvisioner::missingEngineOptions())
                        ->live()
                        ->required(),
                    Placeholder::make('install_preview')
                        ->label(RivoLang::label('APT-Installationsbefehl', 'APT Install Command'))
                        ->content(function (Get $get): HtmlString {
                            $eng = (string) ($get('engine') ?: '');
                            if ($eng === '') {
                                return new HtmlString('<span class="text-xs text-gray-500">—</span>');
                            }

                            return new HtmlString(
                                '<div class="rounded-lg bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-white/10 p-3 font-mono text-xs break-all text-gray-700 dark:text-gray-200">'
                                . e(DatabaseEngineProvisioner::installCommand($eng))
                                . '</div>'
                            );
                        }),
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
