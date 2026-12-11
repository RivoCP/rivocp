<?php

namespace App\Filament\Resources\FtpUsers\Schemas;

use App\Models\WebDomain;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FtpUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('parent_domain_id')
                ->label('Website')
                ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                ->searchable()
                ->required(),
            TextInput::make('username')->label(\App\Support\RivoLang::label('FTP-Benutzername', 'FTP Username'))->required()->maxLength(64),
            TextInput::make('password')
                ->label(\App\Support\RivoLang::label('Passwort (leer lassen zum Beibehalten)', 'Password (leave blank to keep current)'))
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => crypt($state, '$6$rounds=5000$'.bin2hex(random_bytes(8)).'$')),
            TextInput::make('dir')->label(\App\Support\RivoLang::label('Verzeichnis', 'Directory'))->maxLength(255),
            TextInput::make('quota_size')->label(\App\Support\RivoLang::label('Speicherlimit (MB, -1 = unbegrenzt)', 'Quota (MB, -1 = unlimited)'))->numeric()->default(-1),
            Select::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
