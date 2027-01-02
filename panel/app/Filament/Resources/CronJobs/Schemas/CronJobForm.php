<?php

namespace App\Filament\Resources\CronJobs\Schemas;

use App\Models\WebDomain;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CronJobForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('parent_domain_id')
                ->label('Website')
                ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                ->searchable()
                ->required(),
            Select::make('type')
                ->label(\App\Support\RivoLang::label('Cron-Typ', 'Cron Type'))
                ->options([
                    'url' => 'URL',
                    'chrooted' => \App\Support\RivoLang::label('Chrooted (isoliert)', 'Chrooted'),
                    'full' => \App\Support\RivoLang::label('Vollzugriff', 'Full'),
                ])
                ->default('chrooted')
                ->required(),
            TextInput::make('command')->label(\App\Support\RivoLang::label('Befehl / URL', 'Command / URL'))->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('run_min')->label(\App\Support\RivoLang::label('Minuten', 'Minutes'))->default('*')->required(),
            TextInput::make('run_hour')->label(\App\Support\RivoLang::label('Stunden', 'Hours'))->default('*')->required(),
            TextInput::make('run_mday')->label(\App\Support\RivoLang::label('Tage (Monat)', 'Days of Month'))->default('*')->required(),
            TextInput::make('run_month')->label(\App\Support\RivoLang::label('Monate', 'Months'))->default('*')->required(),
            TextInput::make('run_wday')->label(\App\Support\RivoLang::label('Wochentage', 'Days of Week'))->default('*')->required(),
            Select::make('log')->label(\App\Support\RivoLang::label('Ausgabe protokollieren', 'Log Output'))->options(['y' => \App\Support\RivoLang::label('Ja', 'Yes'), 'n' => \App\Support\RivoLang::label('Nein', 'No')])->default('n'),
            Select::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->options(['y' => \App\Support\RivoLang::label('Ja', 'Yes'), 'n' => \App\Support\RivoLang::label('Nein', 'No')])->default('y'),
        ]);
    }
}
