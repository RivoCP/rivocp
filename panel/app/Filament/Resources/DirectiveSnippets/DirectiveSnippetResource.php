<?php

namespace App\Filament\Resources\DirectiveSnippets;

use App\Support\RivoLang;

use App\Filament\Resources\DirectiveSnippets\Pages\CreateDirectiveSnippet;
use App\Filament\Resources\DirectiveSnippets\Pages\EditDirectiveSnippet;
use App\Filament\Resources\DirectiveSnippets\Pages\ListDirectiveSnippets;
use App\Filament\Resources\DirectiveSnippets\Schemas\DirectiveSnippetForm;
use App\Filament\Resources\DirectiveSnippets\Tables\DirectiveSnippetsTable;
use App\Models\DirectiveSnippet;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DirectiveSnippetResource extends Resource
{
    protected static ?string $model = DirectiveSnippet::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracket;

    protected static ?int $navigationSort = 5;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Direktiven-Vorlage', 'Directive Snippet');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Direktiven-Vorlagen', 'Directive Snippets');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Direktiven-Vorlagen', 'Directive Snippets');
    }


    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return DirectiveSnippetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DirectiveSnippetsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDirectiveSnippets::route('/'),
            'create' => CreateDirectiveSnippet::route('/create'),
            'edit' => EditDirectiveSnippet::route('/{record}/edit'),
        ];
    }
}
