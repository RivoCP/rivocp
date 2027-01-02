<?php

namespace App\Filament\Resources\MailUsers\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class MailUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Mailbox')
                ->columnSpanFull()
                ->tabs([
                    Tab::make(\App\Support\RivoLang::label('Postfach', 'Mailbox'))
                        ->columns(2)
                        ->schema([
                            Select::make('server_id')
                                ->label('Mail Server')
                                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                                ->default(1)
                                ->required(),
                            TextInput::make('email')->label(\App\Support\RivoLang::label('E-Mail-Adresse', 'Email Address'))->email()->required(),
                            TextInput::make('name')->label('Real Name')->maxLength(64),
                            TextInput::make('login')->label('Login (defaults to email)')->maxLength(255),
                            TextInput::make('password')
                                ->label(\App\Support\RivoLang::label('Passwort (leer lassen zum Beibehalten)', 'Password (leave blank to keep current)'))
                                ->password()
                                ->dehydrated(fn (?string $state): bool => filled($state))
                                ->dehydrateStateUsing(fn (string $state): string => crypt($state, '$6$rounds=5000$'.bin2hex(random_bytes(8)).'$')),
                            TextInput::make('quota')->label(\App\Support\RivoLang::label('Speicherlimit (Bytes, 0 = unbegrenzt)', 'Quota (Bytes, 0 = unlimited)'))->numeric()->default(0),
                            Select::make('move_junk')->label('Move Spam to Junk')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
                            Select::make('postfix')->label('Enable Receiving')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
                            Select::make('disableimap')->label('Disable IMAP')->options(['n' => 'No', 'y' => 'Yes'])->default('n'),
                            Select::make('disablepop3')->label('Disable POP3')->options(['n' => 'No', 'y' => 'Yes'])->default('n'),
                        ]),
                    Tab::make(\App\Support\RivoLang::label('Autoresponder & Filter', 'Autoresponder & Sieve'))
                        ->schema([
                            Select::make('autoresponder')->label(\App\Support\RivoLang::label('Autoresponder aktiv', 'Autoresponder Active'))->options(['y' => 'Yes', 'n' => 'No'])->default('n'),
                            TextInput::make('autoresponder_subject')->label('Autoresponder Subject')->default('Out of office reply'),
                            Textarea::make('autoresponder_text')->label('Autoresponder Message')->rows(5),
                            Textarea::make('custom_mailfilter')
                                ->label('Custom Sieve Rules (Dovecot Sieve)')
                                ->rows(8)
                                ->extraInputAttributes(['class' => 'font-mono text-xs']),
                        ]),
                ]),
        ]);
    }
}
