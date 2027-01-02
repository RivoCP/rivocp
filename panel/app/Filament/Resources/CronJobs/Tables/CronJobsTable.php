<?php

namespace App\Filament\Resources\CronJobs\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CronJobsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('run_min')->label(\App\Support\RivoLang::label('Min', 'Min')),
                TextColumn::make('run_hour')->label(\App\Support\RivoLang::label('Stunde', 'Hour')),
                TextColumn::make('run_mday')->label(\App\Support\RivoLang::label('Tag', 'Day')),
                TextColumn::make('run_month')->label(\App\Support\RivoLang::label('Monat', 'Month')),
                TextColumn::make('run_wday')->label(\App\Support\RivoLang::label('Wochentag', 'Weekday')),
                TextColumn::make('command')->label(\App\Support\RivoLang::label('Befehl / URL', 'Command / URL'))->searchable()->limit(60),
                TextColumn::make('type')->label(\App\Support\RivoLang::label('Typ', 'Type'))->badge(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
