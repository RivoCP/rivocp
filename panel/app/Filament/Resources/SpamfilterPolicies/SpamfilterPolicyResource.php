<?php

namespace App\Filament\Resources\SpamfilterPolicies;

use App\Support\RivoLang;

use App\Filament\Resources\SpamfilterPolicies\Pages\CreateSpamfilterPolicy;
use App\Filament\Resources\SpamfilterPolicies\Pages\EditSpamfilterPolicy;
use App\Filament\Resources\SpamfilterPolicies\Pages\ListSpamfilterPolicies;
use App\Filament\Resources\SpamfilterPolicies\Schemas\SpamfilterPolicyForm;
use App\Filament\Resources\SpamfilterPolicies\Tables\SpamfilterPoliciesTable;
use App\Models\SpamfilterPolicy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SpamfilterPolicyResource extends Resource
{
    protected static ?string $model = SpamfilterPolicy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 8;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Spamfilter-Richtlinie', 'Spamfilter Policy');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Spamfilter-Richtlinien', 'Spamfilter Policies');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Spamfilter-Richtlinien (Rspamd)', 'Spamfilter Policies (Rspamd)');
    }


    public static function form(Schema $schema): Schema
    {
        return SpamfilterPolicyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SpamfilterPoliciesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSpamfilterPolicies::route('/'),
            'create' => CreateSpamfilterPolicy::route('/create'),
            'edit' => EditSpamfilterPolicy::route('/{record}/edit'),
        ];
    }
}
