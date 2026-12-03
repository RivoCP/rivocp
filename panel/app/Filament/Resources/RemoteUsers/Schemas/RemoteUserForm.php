<?php

namespace App\Filament\Resources\RemoteUsers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RemoteUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('remote_username')->label('Username')->required()->maxLength(64),
            TextInput::make('remote_password')
                ->label('Password (leave blank to keep current)')
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => crypt($state, '$6$rounds=5000$'.bin2hex(random_bytes(8)).'$')),
            Select::make('remote_access')->label('Remote Access')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
            TextInput::make('remote_ips')->label('Allowed IPs / Hostnames (comma-separated)')->columnSpanFull(),
            Textarea::make('remote_functions')->label('Allowed Remote Functions (semicolon-separated)')->rows(6)->columnSpanFull(),
        ]);
    }
}
