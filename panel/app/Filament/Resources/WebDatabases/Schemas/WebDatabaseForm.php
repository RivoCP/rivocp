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
                ->label('Database Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('database'))
                ->default(1)
                ->required(),
            Select::make('parent_domain_id')
                ->label('Website')
                ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                ->searchable(),
            Select::make('type')
                ->label('Database Type')
                ->options([
                    'mysql' => 'MariaDB / MySQL',
                    'postgresql' => 'PostgreSQL',
                    'valkey' => 'Valkey (Redis-compatible)',
                    'redis' => 'Redis',
                    'dragonfly' => 'Dragonfly',
                    'keydb' => 'KeyDB',
                    'mongodb' => 'MongoDB',
                ])
                ->default('mysql')
                ->required(),
            TextInput::make('database_name')->label('Database Name')->required()->maxLength(64),
            Select::make('database_user_id')
                ->label('Database User')
                ->options(fn () => WebDatabaseUser::query()->pluck('database_user', 'database_user_id'))
                ->searchable(),
            TextInput::make('database_quota')->label('Quota (MB, -1 = unlimited)')->numeric()->default(-1),
            Select::make('database_charset')->label('Charset')->options(['utf8mb4' => 'utf8mb4', 'utf8' => 'utf8', 'latin1' => 'latin1'])->default('utf8mb4'),
            Select::make('remote_access')->label('Remote Access')->options(['y' => 'Yes', 'n' => 'No'])->default('n'),
            TextInput::make('remote_ips')->label('Remote Access IPs (comma-separated)'),
            Select::make('active')->label('Active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
