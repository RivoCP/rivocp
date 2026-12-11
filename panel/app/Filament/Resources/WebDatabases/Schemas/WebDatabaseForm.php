<?php

namespace App\Filament\Resources\WebDatabases\Schemas;

use App\Models\Server;
use App\Models\WebDatabaseUser;
use App\Models\WebDomain;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WebDatabaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label(\App\Support\RivoLang::label('Datenbank-Server', 'Database Server'))
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('database'))
                ->default(1)
                ->required(),
            Select::make('parent_domain_id')
                ->label('Website')
                ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                ->searchable(),
            Select::make('type')
                ->label(\App\Support\RivoLang::label('Datenbank-Typ', 'Database Type'))
                ->options([
                    'mysql' => 'MariaDB / MySQL',
                ])
                ->default('mysql')
                ->helperText('Für PostgreSQL, Valkey, Redis, Dragonfly, KeyDB & MongoDB bitte den Menüpunkt „PostgreSQL, Redis & MongoDB“ nutzen.')
                ->required(),
            TextInput::make('database_name')->label(\App\Support\RivoLang::label('Datenbankname', 'Database Name'))->required()->maxLength(64),
            Select::make('database_user_id')
                ->label(\App\Support\RivoLang::label('Datenbank-Benutzer', 'Database User'))
                ->options(fn () => WebDatabaseUser::query()->pluck('database_user', 'database_user_id'))
                ->searchable(),
            TextInput::make('database_quota')->label(\App\Support\RivoLang::label('Speicherlimit (MB, -1 = unbegrenzt)', 'Quota (MB, -1 = unlimited)'))->numeric()->default(-1),
            Select::make('database_charset')->label('Charset')->options(['utf8mb4' => 'utf8mb4', 'utf8' => 'utf8', 'latin1' => 'latin1'])->default('utf8mb4'),
            Select::make('remote_access')->label(\App\Support\RivoLang::label('Fernzugriff', 'Remote Access'))->options(['y' => 'Yes', 'n' => 'No'])->default('n'),
            TextInput::make('remote_ips')->label(\App\Support\RivoLang::label('Fernzugriff-IPs (kommagetrennt)', 'Remote Access IPs (comma-separated)')),
            Select::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
