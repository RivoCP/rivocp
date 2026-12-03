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
                    Tab::make('Profile')
                        ->columns(2)
                        ->schema([
                            TextInput::make('company_name')->label('Company Name')->maxLength(64),
                            TextInput::make('contact_name')->label('Contact Name')->required()->maxLength(64),
                            TextInput::make('username')->label('Username')->required()->maxLength(64),
                            TextInput::make('email')->label('Email')->email()->maxLength(255),
                            TextInput::make('city')->label('City')->maxLength(64),
                            Select::make('canceled')->label('Canceled')->options(['n' => 'No (Active)', 'y' => 'Yes (Disabled)'])->default('n'),
                        ]),
                    Tab::make('Reseller & Resource Limits')
                        ->columns(3)
                        ->schema([
                            TextInput::make('limit_client')->label('Max Clients (-1 = unlimited)')->numeric()->default(-1)->required(),
                            TextInput::make('limit_web_domain')->label('Max Websites')->numeric()->default(-1),
                            TextInput::make('limit_web_quota')->label('Web Quota (MB)')->numeric()->default(-1),
                            TextInput::make('limit_database')->label('Max Databases')->numeric()->default(-1),
                            TextInput::make('limit_database_quota')->label('DB Quota (MB)')->numeric()->default(-1),
                            TextInput::make('limit_ftp_user')->label('Max FTP Users')->numeric()->default(-1),
                            TextInput::make('limit_shell_user')->label('Max Shell Users')->numeric()->default(0),
                            TextInput::make('limit_cron')->label('Max Cron Jobs')->numeric()->default(0),
                            TextInput::make('limit_maildomain')->label('Max Mail Domains')->numeric()->default(-1),
                            TextInput::make('limit_mailbox')->label('Max Mailboxes')->numeric()->default(-1),
                            TextInput::make('limit_mailquota')->label('Mail Quota (MB)')->numeric()->default(-1),
                            TextInput::make('limit_dns_zone')->label('Max DNS Zones')->numeric()->default(-1),
                        ]),
                ]),
        ]);
    }
}
