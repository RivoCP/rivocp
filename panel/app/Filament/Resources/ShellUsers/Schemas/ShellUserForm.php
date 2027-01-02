<?php

namespace App\Filament\Resources\ShellUsers\Schemas;

use App\Models\WebDomain;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShellUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('parent_domain_id')
                ->label('Website')
                ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                ->searchable()
                ->required(),
            TextInput::make('username')->label(\App\Support\RivoLang::label('Shell-Benutzername', 'Shell Username'))->required()->maxLength(64),
            TextInput::make('password')
                ->label(\App\Support\RivoLang::label('Passwort (leer lassen zum Beibehalten)', 'Password (leave blank to keep current)'))
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => crypt($state, '$6$rounds=5000$'.bin2hex(random_bytes(8)).'$')),
            Select::make('chroot')->label(\App\Support\RivoLang::label('Chroot-Shell', 'Chroot Shell'))->options(['jailkit' => 'Jailkit', 'no' => \App\Support\RivoLang::label('Keine', 'None')])->default('jailkit'),
            TextInput::make('quota_size')->label(\App\Support\RivoLang::label('Speicherlimit (MB, -1 = unbegrenzt)', 'Quota (MB, -1 = unlimited)'))->numeric()->default(-1),
            Textarea::make('ssh_rsa')->label(\App\Support\RivoLang::label('Öffentlicher SSH-Schlüssel (RSA / Ed25519)', 'SSH-RSA / Ed25519 Public Key'))->rows(4)->columnSpanFull(),
            Select::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->options(['y' => \App\Support\RivoLang::label('Ja', 'Yes'), 'n' => \App\Support\RivoLang::label('Nein', 'No')])->default('y'),
        ]);
    }
}
