<?php

namespace App\Filament\Resources\MailGets\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MailGetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Mail Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                ->default(1)
                ->required(),
            Select::make('type')->label(\App\Support\RivoLang::label('Protokoll', 'Protocol'))->options(['imap' => 'IMAP', 'imapssl' => 'IMAP SSL', 'pop3' => 'POP3', 'pop3ssl' => 'POP3 SSL'])->default('imapssl'),
            TextInput::make('source_server')->label(\App\Support\RivoLang::label('Quell-Server', 'Source Server'))->required(),
            TextInput::make('source_username')->label(\App\Support\RivoLang::label('Quell-Benutzername', 'Source Username'))->required(),
            TextInput::make('source_password')->label(\App\Support\RivoLang::label('Quell-Passwort', 'Source Password'))->password()->dehydrated(fn (?string $state): bool => filled($state)),
            TextInput::make('destination')->label('Destination Mailbox')->email()->required(),
            Select::make('source_delete')->label('Delete after Retrieval')->options(['y' => 'Yes', 'n' => 'No'])->default('n'),
            Select::make('active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
