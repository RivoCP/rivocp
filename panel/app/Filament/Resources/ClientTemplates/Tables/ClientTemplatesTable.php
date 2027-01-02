<?php

namespace App\Filament\Resources\ClientTemplates\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClientTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('template_id')->label('ID')->sortable(),
                TextColumn::make('template_name')->label(\App\Support\RivoLang::label('Vorlagenname', 'Template Name'))->searchable()->sortable(),
                TextColumn::make('template_type')
                    ->label(\App\Support\RivoLang::label('Typ', 'Type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'm' ? 'Master' : 'Addon'),
                TextColumn::make('limit_web_domain')->label('Websites'),
                TextColumn::make('limit_mailbox')->label(\App\Support\RivoLang::label('Postfächer', 'Mailboxes')),
                TextColumn::make('limit_database')->label(\App\Support\RivoLang::label('Datenbanken', 'Databases')),
                TextColumn::make('limit_dns_zone')->label(\App\Support\RivoLang::label('DNS-Zonen', 'DNS Zones')),
            ])
            ->recordActions([EditAction::make()]);
    }
}
