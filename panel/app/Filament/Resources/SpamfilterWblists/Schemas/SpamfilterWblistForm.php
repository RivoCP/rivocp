<?php

namespace App\Filament\Resources\SpamfilterWblists\Schemas;

use App\Models\Server;
use App\Models\SpamfilterUser;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SpamfilterWblistForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Mail Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                ->default(1)
                ->required(),
            Select::make('rid')
                ->label('Spamfilter User')
                ->options(fn () => SpamfilterUser::query()->pluck('email', 'id'))
                ->searchable()
                ->required(),
            Select::make('wb')->label(\App\Support\RivoLang::label('Typ', 'Type'))->options(['W' => 'Whitelist', 'B' => 'Blacklist'])->default('W')->required(),
            TextInput::make('email')->label('Sender Email / @domain')->required(),
            TextInput::make('priority')->numeric()->default(5),
            Select::make('active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
