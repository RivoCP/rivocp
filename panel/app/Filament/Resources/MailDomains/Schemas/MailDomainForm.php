<?php

namespace App\Filament\Resources\MailDomains\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MailDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Mail Server')
                ->options(fn () => Server::query()->where('mail_server', 1)->pluck('server_name', 'server_id'))
                ->default(1)
                ->required(),
            TextInput::make('domain')->label('Mail Domain')->required()->maxLength(255),
            Select::make('dkim')->label('DKIM Signing (Rspamd)')->options(['y' => 'Enabled', 'n' => 'Disabled'])->default('y'),
            TextInput::make('dkim_selector')->label('DKIM Selector')->default('default')->maxLength(63),
            Textarea::make('dkim_public')->label('DKIM Public Key')->rows(4)->columnSpanFull(),
            Select::make('active')->label('Active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
