<?php

namespace App\Filament\Resources\MailForwardings\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MailForwardingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Mail Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                ->default(1)
                ->required(),
            Select::make('type')->options([
                'alias' => 'Email Alias',
                'forward' => 'Email Forward',
                'catchall' => 'Email Catchall',
                'aliasdomain' => 'Email Alias Domain',
            ])->default('alias')->required(),
            TextInput::make('source')->label(\App\Support\RivoLang::label('Quelladresse / @domain', 'Source Address / @domain'))->required(),
            Textarea::make('destination')->label(\App\Support\RivoLang::label('Zieladresse(n)', 'Destination Address(es)'))->rows(3)->required()->columnSpanFull(),
            Select::make('active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
