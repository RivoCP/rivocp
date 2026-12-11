<?php

namespace App\Filament\Resources\Clients\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('company_name')
                    ->label(\App\Support\RivoLang::label('Firmenname', 'Company Name'))
                    ->maxLength(64),
                TextInput::make('contact_name')
                    ->label(\App\Support\RivoLang::label('Ansprechpartner', 'Contact Name'))
                    ->required()
                    ->maxLength(64),
                TextInput::make('username')
                    ->label(\App\Support\RivoLang::label('Benutzername', 'Username'))
                    ->required()
                    ->maxLength(64),
                TextInput::make('email')
                    ->label(\App\Support\RivoLang::label('E-Mail', 'Email'))
                    ->email()
                    ->maxLength(255),
                TextInput::make('city')
                    ->label(\App\Support\RivoLang::label('Stadt', 'City'))
                    ->maxLength(64),
                Select::make('canceled')
                    ->label('Canceled')
                    ->options(['n' => 'No (Active)', 'y' => 'Yes (Disabled)'])
                    ->default('n'),
            ]);
    }
}
