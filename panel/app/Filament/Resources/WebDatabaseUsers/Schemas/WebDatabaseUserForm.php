<?php

namespace App\Filament\Resources\WebDatabaseUsers\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WebDatabaseUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label(\App\Support\RivoLang::label('Datenbank-Server', 'Database Server'))
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('database'))
                ->default(1)
                ->required(),
            TextInput::make('database_user')->label(\App\Support\RivoLang::label('Datenbank-Benutzer', 'Database User'))->required()->maxLength(64),
            TextInput::make('database_password')
                ->label(\App\Support\RivoLang::label('Passwort (leer lassen zum Beibehalten)', 'Password (leave blank to keep current)'))
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state)),
        ]);
    }
}
