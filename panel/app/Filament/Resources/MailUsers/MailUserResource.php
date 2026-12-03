<?php

namespace App\Filament\Resources\MailUsers;

use App\Support\RivoLang;

use App\Filament\Resources\MailUsers\Pages\CreateMailUser;
use App\Filament\Resources\MailUsers\Pages\EditMailUser;
use App\Filament\Resources\MailUsers\Pages\ListMailUsers;
use App\Filament\Resources\MailUsers\Schemas\MailUserForm;
use App\Filament\Resources\MailUsers\Tables\MailUsersTable;
use App\Models\MailUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MailUserResource extends Resource
{
    protected static ?string $model = MailUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::t('Email Mailbox', 'Mailboxes');
    }


    public static function form(Schema $schema): Schema
    {
        return MailUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MailUsersTable::configure($table);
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
            'index' => ListMailUsers::route('/'),
            'create' => CreateMailUser::route('/create'),
            'edit' => EditMailUser::route('/{record}/edit'),
        ];
    }
}
