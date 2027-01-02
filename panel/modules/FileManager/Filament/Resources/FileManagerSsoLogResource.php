<?php

namespace RivoCP\FileManager\Filament\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\FileManager\Filament\Resources\Pages\ListFileManagerSsoLogs;
use RivoCP\FileManager\Models\FileManagerSsoToken;

class FileManagerSsoLogResource extends Resource
{
    protected static ?string $model = FileManagerSsoToken::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static ?int $navigationSort = 7;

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
        return \App\Support\RivoLang::label('Dateimanager-SSO-Eintrag', 'File Manager SSO Entry');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Dateimanager-SSO-Audit', 'File Manager SSO Audit');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Dateimanager SSO-Audit', 'File Manager SSO Audit');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(\App\Support\RivoLang::label('Keine Dateimanager-SSO-Einträge', 'No File Manager SSO entries'))
            ->defaultSort('token_id', 'desc')
            ->columns([
                TextColumn::make('domain')->label('Website')->searchable(),
                TextColumn::make('chroot_path')->label(\App\Support\RivoLang::label('Chroot-Pfad', 'Chroot Path')),
                TextColumn::make('system_user')->label(\App\Support\RivoLang::label('Systembenutzer', 'System User')),
                TextColumn::make('rivo_user_id')->label(\App\Support\RivoLang::label('RivoCP-Benutzer #', 'RivoCP User #')),
                TextColumn::make('ip_address')->label(\App\Support\RivoLang::label('Client-IP', 'Client IP')),
                TextColumn::make('expires_at')->label(\App\Support\RivoLang::label('Läuft ab', 'Expires'))->dateTime()->sortable(),
                TextColumn::make('created_at')->label(\App\Support\RivoLang::label('Ausgestellt', 'Issued'))->dateTime()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFileManagerSsoLogs::route('/'),
        ];
    }
}
