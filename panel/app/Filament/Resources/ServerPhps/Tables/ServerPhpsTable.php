<?php

namespace App\Filament\Resources\ServerPhps\Tables;

use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ServerPhpsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sortprio')
            ->columns([
                TextColumn::make('name')
                    ->label(RivoLang::label('PHP-Version', 'PHP Version'))
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('server.server_name')
                    ->label(RivoLang::label('Webserver', 'Web Server'))
                    ->placeholder(fn ($record) => 'Server #' . $record->server_id)
                    ->sortable(),
                TextColumn::make('php_fpm_init_script')
                    ->label(RivoLang::label('FPM-Dienst', 'FPM Service'))
                    ->searchable(),
                TextColumn::make('php_fpm_pool_dir')
                    ->label(RivoLang::label('FPM-Pool-Ordner', 'FPM Pool Dir'))
                    ->toggleable(),
                TextColumn::make('php_cli_binary')
                    ->label(RivoLang::label('CLI-Binary', 'CLI Binary'))
                    ->toggleable(),
                IconColumn::make('active')
                    ->label(RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->filters([
                SelectFilter::make('server_id')
                    ->label(RivoLang::label('Webserver', 'Web Server'))
                    ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('web')),
            ])
            ->recordActions([EditAction::make()]);
    }
}
