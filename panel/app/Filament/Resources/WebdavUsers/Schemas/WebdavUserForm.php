<?php

namespace App\Filament\Resources\WebdavUsers\Schemas;

use App\Models\WebDomain;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WebdavUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('parent_domain_id')
                ->label('Website')
                ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                ->searchable()
                ->required(),
            TextInput::make('username')->label(\App\Support\RivoLang::label('WebDAV-Benutzername', 'WebDAV Username'))->required()->maxLength(64),
            TextInput::make('password')
                ->label(\App\Support\RivoLang::label('Passwort (leer lassen zum Beibehalten)', 'Password (leave blank to keep current)'))
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state)),
            TextInput::make('dir')->label(\App\Support\RivoLang::label('Verzeichnis', 'Directory'))->required()->maxLength(255),
            Select::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
