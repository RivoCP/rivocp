<?php

namespace App\Filament\Resources\IspconfigUsers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class IspconfigUserForm
{
    public static function configure(Schema $schema): Schema
    {
        $languages = collect(glob(lang_path('*'), GLOB_ONLYDIR) ?: [])
            ->map(fn (string $path): string => basename($path))
            ->sort()
            ->mapWithKeys(fn (string $code): array => [$code => strtoupper($code)])
            ->all();

        return $schema->components([
            TextInput::make('username')->required()->maxLength(64),
            TextInput::make('passwort')
                ->label('Password (leave blank to keep current)')
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
            Select::make('typ')
                ->label('Role')
                ->options(['admin' => 'Administrator', 'user' => 'User / Client'])
                ->default('user')
                ->required(),
            Select::make('language')
                ->label('Interface Language')
                ->options($languages ?: ['en' => 'EN', 'de' => 'DE'])
                ->default('en')
                ->searchable(),
            Toggle::make('active')->label('Active')->default(true),
        ]);
    }
}
