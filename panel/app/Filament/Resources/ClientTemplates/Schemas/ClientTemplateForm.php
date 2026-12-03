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
            Select::make('template_type')->label('Type')->options(['m' => 'Master Template', 'a' => 'Addon Template'])->default('m'),
            TextInput::make('limit_web_domain')->label('Max Websites (-1 = unlimited)')->numeric()->default(-1),
            TextInput::make('limit_web_quota')->label('Web Quota (MB)')->numeric()->default(-1),
            TextInput::make('limit_database')->label('Max Databases')->numeric()->default(-1),
            TextInput::make('limit_database_quota')->label('DB Quota (MB)')->numeric()->default(-1),
            TextInput::make('limit_ftp_user')->label('Max FTP Users')->numeric()->default(-1),
            TextInput::make('limit_shell_user')->label('Max Shell Users')->numeric()->default(0),
            TextInput::make('limit_maildomain')->label('Max Mail Domains')->numeric()->default(-1),
            TextInput::make('limit_mailbox')->label('Max Mailboxes')->numeric()->default(-1),
            TextInput::make('limit_mailquota')->label('Mail Quota (MB)')->numeric()->default(-1),
            TextInput::make('limit_dns_zone')->label('Max DNS Zones')->numeric()->default(-1),
        ]);
    }
}
