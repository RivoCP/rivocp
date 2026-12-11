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
                ->label('Cron Type')
                ->options(['url' => 'URL', 'chrooted' => 'Chrooted', 'full' => 'Full'])
                ->default('chrooted')
                ->required(),
            TextInput::make('command')->label(\App\Support\RivoLang::label('Befehl / URL', 'Command / URL'))->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('run_min')->label('Minutes')->default('*')->required(),
            TextInput::make('run_hour')->label('Hours')->default('*')->required(),
            TextInput::make('run_mday')->label('Days of Month')->default('*')->required(),
            TextInput::make('run_month')->label('Months')->default('*')->required(),
            TextInput::make('run_wday')->label('Days of Week')->default('*')->required(),
            Select::make('log')->label('Log Output')->options(['y' => 'Yes', 'n' => 'No'])->default('n'),
            Select::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
