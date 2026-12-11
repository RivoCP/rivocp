<?php

namespace App\Filament\Resources\Resellers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ResellersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('client_id')->label('ID')->sortable(),
                TextColumn::make('company_name')->label(\App\Support\RivoLang::label('Firma', 'Company'))->searchable()->sortable(),
                TextColumn::make('contact_name')->label(\App\Support\RivoLang::label('Kontakt', 'Contact'))->searchable()->sortable(),
                TextColumn::make('username')->label(\App\Support\RivoLang::label('Benutzername', 'Username'))->searchable()->sortable(),
                TextColumn::make('limit_client')->label(\App\Support\RivoLang::label('Max. Kunden', 'Max Clients'))->sortable(),
                TextColumn::make('limit_web_domain')->label(\App\Support\RivoLang::label('Max. Websites', 'Max Websites'))->sortable(),
                TextColumn::make('limit_maildomain')->label(\App\Support\RivoLang::label('Max. E-Mail-Domains', 'Max Mail Domains'))->sortable(),
                IconColumn::make('canceled')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->canceled !== 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
