<?php

namespace App\Filament\Resources\MailAllowedSenders;

use App\Filament\Resources\MailAllowedSenders\Pages\CreateMailAllowedSender;
use App\Filament\Resources\MailAllowedSenders\Pages\EditMailAllowedSender;
use App\Filament\Resources\MailAllowedSenders\Pages\ListMailAllowedSenders;
use App\Models\MailAllowedSender;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MailAllowedSenderResource extends Resource
{
    protected static ?string $model = MailAllowedSender::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 4;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('mail');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Erlaubter Absender', 'Allowed Sender');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Erlaubte Absender', 'Allowed Senders');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Erlaubte Absender', 'Allowed Senders');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Restrict Senders for Forwarding / Distribution Lists (#6812)')
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Mail Server')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('mail'))
                        ->default(1)
                        ->required(),
                    TextInput::make('list_address')
                        ->label(\App\Support\RivoLang::label('Weiterleitungs- / Listenadresse', 'Forwarding / List Address'))
                        ->email()
                        ->placeholder('news@example.com')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('sender_address')
                        ->label(\App\Support\RivoLang::label('Erlaubte Absenderadresse oder @domain', 'Allowed Sender Address or @domain'))
                        ->placeholder('editor@example.com')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('notes')
                        ->label(\App\Support\RivoLang::label('Notizen / Beschreibung', 'Notes / Description (#5301)'))
                        ->maxLength(255),
                    Toggle::make('active')
                        ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(\App\Support\RivoLang::label('Keine erlaubten Absender', 'No allowed senders'))
            ->columns([
                TextColumn::make('list_address')->label(\App\Support\RivoLang::label('Liste / Weiterleitung', 'List / Forwarding'))->searchable()->sortable(),
                TextColumn::make('sender_address')->label(\App\Support\RivoLang::label('Erlaubter Absender', 'Allowed Sender'))->searchable()->sortable(),
                TextColumn::make('notes')->label(\App\Support\RivoLang::label('Notizen', 'Notes'))->limit(40),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record) => $record?->active === 'y'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMailAllowedSenders::route('/'),
            'create' => CreateMailAllowedSender::route('/create'),
            'edit' => EditMailAllowedSender::route('/{record}/edit'),
        ];
    }
}
