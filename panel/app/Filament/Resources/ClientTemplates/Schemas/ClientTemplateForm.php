<?php

namespace App\Filament\Resources\ClientTemplates\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ClientTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('template_name')->label('Template Name')->required()->maxLength(64),
            Select::make('template_type')->label(\App\Support\RivoLang::label('Typ', 'Type'))->options(['m' => 'Master Template', 'a' => 'Addon Template'])->default('m'),
            TextInput::make('limit_web_domain')->label(\App\Support\RivoLang::label('Max. Websites (-1 = unbegrenzt)', 'Max Websites (-1 = unlimited)'))->numeric()->default(-1),
            TextInput::make('limit_web_quota')->label(\App\Support\RivoLang::label('Web-Speicher (MB)', 'Web Quota (MB)'))->numeric()->default(-1),
            TextInput::make('limit_database')->label(\App\Support\RivoLang::label('Max. Datenbanken', 'Max Databases'))->numeric()->default(-1),
            TextInput::make('limit_database_quota')->label(\App\Support\RivoLang::label('DB-Speicher (MB)', 'DB Quota (MB)'))->numeric()->default(-1),
            TextInput::make('limit_ftp_user')->label(\App\Support\RivoLang::label('Max. FTP-Benutzer', 'Max FTP Users'))->numeric()->default(-1),
            TextInput::make('limit_shell_user')->label(\App\Support\RivoLang::label('Max. Shell-Benutzer', 'Max Shell Users'))->numeric()->default(0),
            TextInput::make('limit_maildomain')->label(\App\Support\RivoLang::label('Max. E-Mail-Domains', 'Max Mail Domains'))->numeric()->default(-1),
            TextInput::make('limit_mailbox')->label(\App\Support\RivoLang::label('Max. Postfächer', 'Max Mailboxes'))->numeric()->default(-1),
            TextInput::make('limit_mailquota')->label(\App\Support\RivoLang::label('Mail-Speicher (MB)', 'Mail Quota (MB)'))->numeric()->default(-1),
            TextInput::make('limit_dns_zone')->label(\App\Support\RivoLang::label('Max. DNS-Zonen', 'Max DNS Zones'))->numeric()->default(-1),
        ]);
    }
}
