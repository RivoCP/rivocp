<?php

namespace App\Filament\Resources\MailTransports\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MailTransportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Mail Server')
                ->options(fn () => Server::query()->where('mail_server', 1)->pluck('server_name', 'server_id'))
                ->default(1)
                ->required(),
            TextInput::make('domain')->label('Domain')->required(),
            TextInput::make('transport')->label('Transport (e.g. smtp:[mail.example.com]:25)')->required(),
            TextInput::make('sort_order')->label('Sort Order')->numeric()->default(5),
            Select::make('active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
