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
                    ->label('Company Name')
                    ->maxLength(64),
                TextInput::make('contact_name')
                    ->label('Contact Name')
                    ->required()
                    ->maxLength(64),
                TextInput::make('username')
                    ->label('Username')
                    ->required()
                    ->maxLength(64),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),
                TextInput::make('city')
                    ->label('City')
                    ->maxLength(64),
                Select::make('canceled')
                    ->label('Canceled')
                    ->options(['n' => 'No (Active)', 'y' => 'Yes (Disabled)'])
                    ->default('n'),
            ]);
    }
}
