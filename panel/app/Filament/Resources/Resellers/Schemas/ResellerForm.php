<?php

namespace App\Filament\Resources\Resellers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ResellerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Reseller')
                ->columnSpanFull()
                ->tabs([
                    Tab::make(\App\Support\RivoLang::label('Profil', 'Profile'))
                        ->columns(2)
                        ->schema([
                            TextInput::make('company_name')->label(\App\Support\RivoLang::label('Firmenname', 'Company Name'))->maxLength(64),
                            TextInput::make('contact_name')->label(\App\Support\RivoLang::label('Ansprechpartner', 'Contact Name'))->required()->maxLength(64),
                            TextInput::make('username')->label(\App\Support\RivoLang::label('Benutzername', 'Username'))->required()->maxLength(64),
                            TextInput::make('email')->label(\App\Support\RivoLang::label('E-Mail', 'Email'))->email()->maxLength(255),
                            TextInput::make('city')->label(\App\Support\RivoLang::label('Stadt', 'City'))->maxLength(64),
                            Select::make('canceled')->label('Canceled')->options(['n' => 'No (Active)', 'y' => 'Yes (Disabled)'])->default('n'),
                        ]),
                    Tab::make(\App\Support\RivoLang::label('Reseller & Limits', 'Reseller & Limits'))
                        ->columns(3)
                        ->schema([
                            TextInput::make('limit_client')->label(\App\Support\RivoLang::label('Max. Kunden (-1 = unbegrenzt)', 'Max Clients (-1 = unlimited)'))->numeric()->default(-1)->required(),
                            TextInput::make('limit_web_domain')->label(\App\Support\RivoLang::label('Max. Websites', 'Max Websites'))->numeric()->default(-1),
                            TextInput::make('limit_web_quota')->label(\App\Support\RivoLang::label('Web-Speicher (MB)', 'Web Quota (MB)'))->numeric()->default(-1),
                            TextInput::make('limit_database')->label(\App\Support\RivoLang::label('Max. Datenbanken', 'Max Databases'))->numeric()->default(-1),
                            TextInput::make('limit_database_quota')->label(\App\Support\RivoLang::label('DB-Speicher (MB)', 'DB Quota (MB)'))->numeric()->default(-1),
                            TextInput::make('limit_ftp_user')->label(\App\Support\RivoLang::label('Max. FTP-Benutzer', 'Max FTP Users'))->numeric()->default(-1),
                            TextInput::make('limit_shell_user')->label(\App\Support\RivoLang::label('Max. Shell-Benutzer', 'Max Shell Users'))->numeric()->default(0),
                            TextInput::make('limit_cron')->label(\App\Support\RivoLang::label('Max. Cronjobs', 'Max Cron Jobs'))->numeric()->default(0),
                            TextInput::make('limit_maildomain')->label(\App\Support\RivoLang::label('Max. E-Mail-Domains', 'Max Mail Domains'))->numeric()->default(-1),
                            TextInput::make('limit_mailbox')->label(\App\Support\RivoLang::label('Max. Postfächer', 'Max Mailboxes'))->numeric()->default(-1),
                            TextInput::make('limit_mailquota')->label(\App\Support\RivoLang::label('Mail-Speicher (MB)', 'Mail Quota (MB)'))->numeric()->default(-1),
                            TextInput::make('limit_dns_zone')->label(\App\Support\RivoLang::label('Max. DNS-Zonen', 'Max DNS Zones'))->numeric()->default(-1),
                        ]),
                ]),
        ]);
    }
}
