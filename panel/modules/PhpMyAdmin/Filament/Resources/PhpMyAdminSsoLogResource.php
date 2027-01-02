<?php

namespace RivoCP\PhpMyAdmin\Filament\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\PhpMyAdmin\Filament\Resources\Pages\ListPhpMyAdminSsoLogs;
use RivoCP\PhpMyAdmin\Models\PhpMyAdminSsoToken;

class PhpMyAdminSsoLogResource extends Resource
{
    protected static ?string $model = PhpMyAdminSsoToken::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 6;

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Support\RivoLang::group('security');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('phpMyAdmin-SSO-Eintrag', 'phpMyAdmin SSO Entry');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('phpMyAdmin-SSO-Audit', 'phpMyAdmin SSO Audit');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('phpMyAdmin SSO-Audit', 'phpMyAdmin SSO Audit');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(\App\Support\RivoLang::label('Keine phpMyAdmin-SSO-Einträge', 'No phpMyAdmin SSO entries'))
            ->defaultSort('token_id', 'desc')
            ->columns([
                TextColumn::make('database_name')->label(\App\Support\RivoLang::label('Datenbank', 'Database'))->searchable(),
                TextColumn::make('db_username')->label(\App\Support\RivoLang::label('DB-Benutzer', 'DB User'))->searchable(),
                TextColumn::make('rivo_user_id')->label(\App\Support\RivoLang::label('RivoCP-Benutzer #', 'RivoCP User #')),
                TextColumn::make('ip_address')->label(\App\Support\RivoLang::label('Client-IP', 'Client IP')),
                TextColumn::make('expires_at')->label(\App\Support\RivoLang::label('Läuft ab', 'Expires'))->dateTime()->sortable(),
                TextColumn::make('created_at')->label(\App\Support\RivoLang::label('Ausgestellt', 'Issued'))->dateTime()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhpMyAdminSsoLogs::route('/'),
        ];
    }
}
