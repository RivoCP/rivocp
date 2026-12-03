<?php

namespace App\Filament\Resources\SpamfilterUsers\Schemas;

use App\Models\Server;
use App\Models\SpamfilterPolicy;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SpamfilterUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Mail Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                ->default(1)
                ->required(),
            TextInput::make('email')->label('Email / @domain')->required(),
            TextInput::make('fullname')->label('Name')->required(),
            Select::make('policy_id')
                ->label('Rspamd Policy')
                ->options(fn () => SpamfilterPolicy::query()->pluck('policy_name', 'id'))
                ->required(),
            TextInput::make('priority')->numeric()->default(5),
        ]);
    }
}
