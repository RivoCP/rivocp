<?php

namespace App\Filament\Resources\ClientTemplates;

use App\Support\RivoLang;

use App\Filament\Resources\ClientTemplates\Pages\CreateClientTemplate;
use App\Filament\Resources\ClientTemplates\Pages\EditClientTemplate;
use App\Filament\Resources\ClientTemplates\Pages\ListClientTemplates;
use App\Filament\Resources\ClientTemplates\Schemas\ClientTemplateForm;
use App\Filament\Resources\ClientTemplates\Tables\ClientTemplatesTable;
use App\Models\ClientTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ClientTemplateResource extends Resource
{
    protected static ?string $model = ClientTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('clients');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Limit-Vorlage', 'Limit Template');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Limit-Vorlagen', 'Limit Templates');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Limit-Vorlagen', 'Limit Templates');
    }


    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return ClientTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientTemplatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientTemplates::route('/'),
            'create' => CreateClientTemplate::route('/create'),
            'edit' => EditClientTemplate::route('/{record}/edit'),
        ];
    }
}
