<?php

namespace App\Filament\Resources\ServerPhps\Pages;

use App\Filament\Resources\ServerPhps\ServerPhpResource;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use RivoCP\Web\Services\PhpVersionAutoConfigService;

class ListServerPhps extends ListRecords
{
    protected static string $resource = ServerPhpResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('auto_detect_php')
                ->label(RivoLang::label('Installierte PHP-Versionen erkennen', 'Auto-Detect Installed PHP'))
                ->icon(Heroicon::OutlinedSparkles)
                ->color('success')
                ->form([
                    Select::make('server_id')
                        ->label(RivoLang::label('Ziel-Webserver', 'Target Web Server'))
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('web'))
                        ->default(1)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $result = app(PhpVersionAutoConfigService::class)->autoDetectAndSync((int) $data['server_id']);

                    if ($result['detected'] === 0) {
                        Notification::make()
                            ->title(RivoLang::label('Keine lokalen PHP-FPM-Pools erkannt', 'No local PHP-FPM pools detected'))
                            ->body(RivoLang::label(
                                'Auf entfernten Web-Nodes erkennt rivocpd PHP-Versionen automatisch — oder nutze „Presets anlegen“, um Versionen sofort zu registrieren.',
                                'On remote multi-server web nodes, rivocpd auto-discovers PHP versions — or use "Auto-Configure Presets" to register versions immediately.'
                            ))
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(RivoLang::label('PHP-Versionen automatisch erkannt', 'PHP versions auto-configured'))
                        ->body(RivoLang::label(
                            sprintf(
                                '%d Version(en) erkannt: %s (%d neu angelegt, %d aktualisiert).',
                                $result['detected'],
                                implode(', ', $result['versions']),
                                $result['created'],
                                $result['updated']
                            ),
                            sprintf(
                                'Detected %d version(s): %s (%d created, %d updated).',
                                $result['detected'],
                                implode(', ', $result['versions']),
                                $result['created'],
                                $result['updated']
                            )
                        ))
                        ->success()
                        ->send();
                }),
            Action::make('auto_provision_presets')
                ->label(RivoLang::label('Presets anlegen', 'Auto-Configure Presets'))
                ->icon(Heroicon::OutlinedCpuChip)
                ->color('info')
                ->form([
                    Select::make('server_id')
                        ->label(RivoLang::label('Ziel-Webserver', 'Target Web Server'))
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('web'))
                        ->default(1)
                        ->required(),
                    Select::make('os_family')
                        ->label(RivoLang::label('OS-Paketlayout', 'OS Package Layout'))
                        ->options([
                            'debian' => 'Debian / Ubuntu (Sury / Ondřej PPA)',
                            'rhel' => 'RHEL / AlmaLinux / Rocky Linux (Remi)',
                        ])
                        ->default('debian')
                        ->required(),
                    CheckboxList::make('versions')
                        ->label(RivoLang::label('Automatisch zu registrierende PHP-Versionen', 'PHP Versions to Register Automatically'))
                        ->options([
                            '8.6' => 'PHP 8.6 (Latest)',
                            '8.5' => 'PHP 8.5',
                            '8.4' => 'PHP 8.4',
                            '8.3' => 'PHP 8.3',
                            '8.2' => 'PHP 8.2',
                            '8.1' => 'PHP 8.1',
                        ])
                        ->default(['8.6', '8.5', '8.4', '8.3'])
                        ->columns(2)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $result = app(PhpVersionAutoConfigService::class)->provisionPresets(
                        (int) $data['server_id'],
                        (array) $data['versions'],
                        (string) $data['os_family']
                    );

                    Notification::make()
                        ->title(RivoLang::label('PHP-Presets automatisch eingerichtet', 'PHP presets configured automatically'))
                        ->body(RivoLang::label(
                            sprintf(
                                'Eingerichtet: %s (%d neu angelegt, %d aktualisiert).',
                                implode(', ', $result['versions']),
                                $result['created'],
                                $result['updated']
                            ),
                            sprintf(
                                'Configured %s (%d created, %d updated).',
                                implode(', ', $result['versions']),
                                $result['created'],
                                $result['updated']
                            )
                        ))
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
