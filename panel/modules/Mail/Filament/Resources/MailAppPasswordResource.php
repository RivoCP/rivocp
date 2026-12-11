<?php

namespace RivoCP\Mail\Filament\Resources;

use App\Models\MailUser;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\Mail\Filament\Resources\Pages\CreateMailAppPassword;
use RivoCP\Mail\Filament\Resources\Pages\ListMailAppPasswords;
use RivoCP\Mail\Models\MailAppPassword;

class MailAppPasswordResource extends Resource
{
    protected static ?string $model = MailAppPassword::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 6;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('App-Passwort', 'App Password');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('App-Passwörter', 'App Passwords');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('E-Mail-App-Passwörter', 'Mail App Passwords');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('mailuser_id')
                ->label(\App\Support\RivoLang::label('Postfach', 'Mailbox'))
                ->options(fn () => MailUser::query()->pluck('email', 'mailuser_id'))
                ->searchable()
                ->required(),
            TextInput::make('label')
                ->label('Device / App Label')
                ->placeholder('Thunderbird Laptop')
                ->required()
                ->maxLength(128),
            TextInput::make('scopes')
                ->label('Allowed Scopes')
                ->default('imap,smtp')
                ->helperText('Comma-separated: imap, smtp, jmap, caldav, carddav')
                ->required(),
            Toggle::make('active')
                ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
                ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('mailUser.email')->label(\App\Support\RivoLang::label('Postfach', 'Mailbox'))->searchable()->sortable(),
                TextColumn::make('label')->label('Label')->searchable(),
                TextColumn::make('scopes')->label('Scopes')->badge()->color('info'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record) => $record?->active === 'y'),
                TextColumn::make('last_used_at')->label(\App\Support\RivoLang::label('Zuletzt genutzt', 'Last Used'))->placeholder('Never'),
            ])
            ->recordActions([
                DeleteAction::make()->label('Revoke'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMailAppPasswords::route('/'),
            'create' => CreateMailAppPassword::route('/create'),
        ];
    }
}
