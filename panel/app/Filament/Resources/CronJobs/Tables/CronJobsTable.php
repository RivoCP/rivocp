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
                TextColumn::make('run_min')->label('Min'),
                TextColumn::make('run_hour')->label('Hour'),
                TextColumn::make('run_mday')->label('Day'),
                TextColumn::make('run_month')->label('Month'),
                TextColumn::make('run_wday')->label('Weekday'),
                TextColumn::make('command')->label(\App\Support\RivoLang::label('Befehl / URL', 'Command / URL'))->searchable()->limit(60),
                TextColumn::make('type')->badge(),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
